<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A complete member-portal registration (the same form as the public page,
 * without email and password: the signed-in login provides those).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function portalRegistrationPayload(array $overrides = []): array
{
    return [
        'first_name' => 'Eric',
        'last_name' => 'Mugisha',
        'gender' => 'Male',
        'date_of_birth' => '1988-02-20',
        'phone' => '+250788222333',
        'address' => '4 Hill Road',
        'city' => 'Kigali',
        'country' => 'Rwanda',
        'membership_type' => 'Regular Member',
        'baptized' => false,
        'communion_participant' => false,
        'emergency_name' => 'Grace Mugisha',
        'emergency_phone' => '+250788222444',
        'emergency_relation' => 'Spouse',
        'consent' => true,
        ...$overrides,
    ];
}

/**
 * Point the app's mailer at a transport that fails the way an unreachable SMTP
 * server does, so tests can cover mail outages without touching the network.
 */
function useUnreachableMailServer(): void
{
    Mail::extend('unreachable', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Connection could not be established with host "smtp.internal.test:587"');
        }

        public function __toString(): string
        {
            return 'unreachable://';
        }
    });

    config(['mail.mailers.unreachable' => ['transport' => 'unreachable'], 'mail.default' => 'unreachable']);
}
