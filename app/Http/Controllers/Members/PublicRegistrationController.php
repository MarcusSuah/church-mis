<?php

namespace App\Http\Controllers\Members;

use App\Concerns\MemberRegistrationRules;
use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\MemberEmails;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public "Join Our Family" form. No login required — submissions land in
 * the Pending Registrations queue with an SSBC-REG-YYYY-NNNNNN reference.
 * The member chooses a password here and signs in with it once approved.
 */
class PublicRegistrationController extends Controller
{
    use MemberRegistrationRules, PasswordValidationRules;

    public function create(): Response
    {
        return Inertia::render('public-member-registration', [
            'church' => [
                'name' => config('church.name'),
                'email' => config('church.email'),
            ],
            // Service times from Church Settings → Website (blank ones are hidden).
            'services' => collect([
                'Sunday School' => config('church.service_sunday_school'),
                'Sunday Worship' => config('church.service_sunday_worship'),
                'Bible Study' => config('church.service_bible_study'),
                'Prayer Meeting' => config('church.service_prayer_meeting'),
            ])->filter()->map(fn ($time, $name) => "{$name}: {$time}")->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->refuseExistingRegistration((string) $request->input('email'));

        $validated = $request->validate([
            ...$this->memberRegistrationRules(),
            'email' => ['required', 'email', 'max:255', 'unique:members,email'],
            // Used to sign in once staff approve the registration.
            'password' => $this->passwordRules(),
        ], [
            ...$this->memberRegistrationMessages(),
            'email.unique' => 'A registration with this email already exists. Contact the church office if you need help.',
        ]);

        $member = new Member([
            ...$this->memberRegistrationAttributes($validated, $request->file('photo')),
            'reg_ref' => Member::nextRegRef(),
        ]);
        // Hashed by the model cast; moved onto the login when staff approve the member.
        $member->forceFill(['pending_password' => $validated['password']])->save();

        MemberEmails::registrationReceived($member, choseSignInPassword: true);

        Notifier::permission(
            'members.view',
            'New member registration',
            "New member registration from {$member->full_name}",
            'member',
            '/pending-registrations',
        );

        Inertia::flash('registration', [
            'reference' => $member->reg_ref,
            'name' => $member->first_name,
            'email' => $member->email,
            // No login yet: it is created with the chosen password when staff approve the registration.
            'has_account' => false,
        ]);

        return back();
    }

    /**
     * Someone registering again with the email of a registration still awaiting review,
     * or of a suspended, inactive or rejected membership, is told why (shown as a popup).
     * Other existing emails get the usual "already exists" message from validation.
     */
    private function refuseExistingRegistration(string $email): void
    {
        $status = $email !== '' ? Member::where('email', $email)->value('status') : null;

        if (in_array($status, Member::AWAITING_REVIEW, true)) {
            throw ValidationException::withMessages([
                'email' => 'A registration with this email is already awaiting approval.',
                'pending_approval' => Member::PENDING_APPROVAL,
            ]);
        }

        if ($lockout = Member::LOCKED_OUT[$status] ?? null) {
            throw ValidationException::withMessages([
                'email' => 'This email belongs to a membership that is not active.',
                'account' => $lockout,
            ]);
        }
    }
}
