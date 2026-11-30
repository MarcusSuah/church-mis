<?php

namespace App\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * The membership registration fields, shared by the public "Join Our Family"
 * form and the member portal so both ask for (and check) the same details.
 * Email and password are not included: the public form asks for them, while
 * a portal user already has a login and registers with its email.
 */
trait MemberRegistrationRules
{
    /** @return array<string, array<int, mixed>> */
    protected function memberRegistrationRules(): array
    {
        return [
            // Step 1 — personal
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:Male,Female'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'marital_status' => ['nullable', 'in:Single,Married,Widowed,Divorced'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            // Step 2 — church
            'membership_type' => ['required', 'in:Regular Member,Associate Member,Junior Member,Transfer Member'],
            'previous_church' => ['nullable', 'string', 'max:150'],
            'previous_denomination' => ['nullable', 'string', 'max:100'],
            'baptized' => ['boolean'],
            'baptism_date' => ['nullable', 'date', 'before_or_equal:today'],
            'communion_participant' => ['boolean'],
            'interests' => ['nullable', 'string', 'max:255'],
            // Step 3 — family
            'family' => ['nullable', 'array'],
            'family.spouse_name' => ['nullable', 'string', 'max:150'],
            'family.spouse_is_member' => ['nullable', 'boolean'],
            'family.children' => ['nullable', 'array', 'max:20'],
            'family.children.*.name' => ['required', 'string', 'max:150'],
            'family.children.*.date_of_birth' => ['nullable', 'date', 'before:tomorrow'],
            // Step 4 — emergency & additional
            'emergency_name' => ['required', 'string', 'max:150'],
            'emergency_phone' => ['required', 'string', 'max:30'],
            'emergency_relation' => ['required', 'string', 'max:50'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'employer' => ['nullable', 'string', 'max:150'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    protected function memberRegistrationMessages(): array
    {
        return [
            'consent.accepted' => 'Please confirm the information is accurate and agree to the privacy notice.',
        ];
    }

    /**
     * The validated registration as member attributes (photo stored, consent
     * dropped, baptism date kept only when baptized).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function memberRegistrationAttributes(array $validated, ?UploadedFile $photo): array
    {
        $baptized = (bool) ($validated['baptized'] ?? false);

        return [
            ...collect($validated)->except(['photo', 'consent', 'password'])->all(),
            'photo_url' => $photo ? asset('storage/'.$photo->store('uploads/members', 'public')) : null,
            'baptized' => $baptized,
            'communion_participant' => (bool) ($validated['communion_participant'] ?? false),
            'baptism_date' => $baptized ? ($validated['baptism_date'] ?? null) : null,
            'status' => 'Pending',
            'date_joined' => now()->toDateString(),
        ];
    }
}
