<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeGoogleUser(array $attributes = []): SocialiteUser
{
    return SocialiteUser::fake(array_merge([
        'id' => 'google-user-123',
        'email' => 'employee@gmail.com',
        'email_verified' => true,
    ], $attributes));
}

test('guest can start Google authentication', function () {
    Socialite::fake('google');

    $this->get(route('auth.google.redirect'))
        ->assertRedirect();
});

test('existing active user can authenticate with verified Google email', function () {
    $user = User::factory()->create([
        'email' => 'employee@gmail.com',
        'type' => null,
    ]);

    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())
        ->google_id->toBe('google-user-123')
        ->google_linked_at->not->toBeNull();
});

test('Google authentication never creates an unknown user', function () {
    Socialite::fake('google', fakeGoogleUser(['email' => 'unknown@gmail.com']));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'unknown@gmail.com']);
});

test('inactive user cannot authenticate with Google', function () {
    User::factory()->create([
        'email' => 'employee@gmail.com',
        'is_active' => false,
    ]);

    Socialite::fake('google', fakeGoogleUser());

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
});

test('user cannot replace an existing Google link', function () {
    User::factory()->create([
        'email' => 'employee@gmail.com',
        'google_id' => 'original-google-id',
        'google_linked_at' => now(),
    ]);

    Socialite::fake('google', fakeGoogleUser(['id' => 'different-google-id']));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
});

test('unverified Google email is rejected', function () {
    User::factory()->create(['email' => 'employee@gmail.com']);
    Socialite::fake('google', fakeGoogleUser(['email_verified' => false]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
});
