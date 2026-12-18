<?php

use App\Enums\UserRole;
use App\Models\User;

// bvcc:staff: the first administrator on a fresh server (docs/deploy.md).

it('creates a verified staff login from options and prints a reset link, not a password', function () {
    $this->artisan('bvcc:staff', ['--name' => 'Ada Admin', '--email' => 'ada@example.com', '--role' => 'events'])
        ->expectsOutputToContain('Created.')
        ->expectsOutputToContain(url('/reset-password/'))
        ->doesntExpectOutputToContain('Password:')
        ->assertSuccessful();

    $user = User::where('email', 'ada@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Events)
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

it('makes an administrator when no role is given', function () {
    $this->artisan('bvcc:staff', ['--name' => 'Ada Admin', '--email' => 'ada@example.com'])->assertSuccessful();

    expect(User::where('email', 'ada@example.com')->value('role'))->toBe(UserRole::Admin);
});

it('refuses a role that is not a staff role, and an email already in use', function () {
    $this->artisan('bvcc:staff', ['--name' => 'Mo Member', '--email' => 'mo@example.com', '--role' => 'member'])->assertFailed();

    User::factory()->create(['email' => 'taken@example.com']);
    $this->artisan('bvcc:staff', ['--name' => 'Taken', '--email' => 'taken@example.com'])->assertFailed();

    expect(User::where('email', 'mo@example.com')->exists())->toBeFalse();
});
