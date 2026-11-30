<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('a missing page renders the friendly error page with its status', function () {
    $this->get('/no-such-page')->assertNotFound()->assertInertia(fn (Assert $p) => $p
        ->component('error')
        ->where('status', 404));
});

test('a page opened with the wrong method renders the error page with 405', function () {
    $this->get('/lock-screen/unlock')->assertStatus(405)->assertInertia(fn (Assert $p) => $p
        ->component('error')
        ->where('status', 405));
});

test('requests that are not page loads get the branded error view with a home button', function () {
    $this->post('/no-such-page')->assertNotFound()
        ->assertSee('Page Not Found')
        ->assertSee("The page you're looking for doesn't exist or has been moved.")
        ->assertSee('Home')
        ->assertSee(config('church.name'));
});

/**
 * Registers a web route that fails with an exception whose message holds details
 * (host names, SQL) that must never reach the browser.
 */
function registerFailingRoute(): void
{
    Route::middleware('web')->match(['GET', 'POST'], '/test-server-error', function () {
        throw new RuntimeException('Connection could not be established with host "smtp.internal.test:587"');
    });
}

test('a server error on a full page load shows the friendly error page, not the debug page, with debug on', function () {
    config(['app.debug' => true]);
    registerFailingRoute();

    $response = $this->get('/test-server-error');

    $response->assertInternalServerError()->assertInertia(fn (Assert $p) => $p
        ->component('error')
        ->where('status', 500)
        ->where('message', 'Something went wrong on our side. Please try again.'));
    $response->assertDontSee('smtp.internal.test');
});

test('a server error during an in-app request sends the user back with an error toast', function () {
    config(['app.debug' => true]);
    registerFailingRoute();

    $response = $this->from('/dashboard')->withHeaders(['X-Inertia' => 'true'])->post('/test-server-error');

    $response->assertRedirect('/dashboard')
        ->assertInertiaFlash('toast.type', 'error')
        ->assertInertiaFlash('toast.message', 'Something went wrong on our side. Please try again.');
});

test('a server error on a plain form post shows the branded error view, not the debug page, with debug on', function () {
    config(['app.debug' => true]);
    registerFailingRoute();

    $response = $this->post('/test-server-error');

    $response->assertInternalServerError()
        ->assertSee('Something Went Wrong')
        ->assertDontSee('smtp.internal.test');
});

test('a server error on a JSON request to a web route uses the API error envelope without exception details', function () {
    config(['app.debug' => true]);
    registerFailingRoute();

    $response = $this->getJson('/test-server-error');

    $response->assertInternalServerError()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Something went wrong on our side. Please try again.')
        ->assertJsonStructure(['meta' => ['reference']])
        ->assertJsonMissingPath('exception')
        ->assertJsonMissingPath('trace');
    $response->assertDontSee('smtp.internal.test');
});
