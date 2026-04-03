<?php

use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('covers verification prompt and resend branches', function () {
    Notification::fake();

    $verifiedUser = User::factory()->create();
    $unverifiedUser = User::factory()->unverified()->create();

    $this->actingAs($verifiedUser)
        ->get(route('verification.notice'))
        ->assertRedirect(route('dashboard', absolute: false));

    $this->actingAs($verifiedUser)
        ->post(route('verification.send'))
        ->assertRedirect(route('dashboard', absolute: false));

    $this->actingAs($unverifiedUser)
        ->post(route('verification.send'))
        ->assertSessionHas('status', 'verification-link-sent')
        ->assertRedirect();

    Notification::assertSentTo($unverifiedUser, VerifyEmail::class);
});

it('covers password reset failure branches and notification command recovery branches', function () {
    Password::shouldReceive('sendResetLink')
        ->once()
        ->andReturn(Password::INVALID_USER);

    $this->post(route('password.email'), [
        'email' => 'invalid@example.com',
    ])->assertSessionHasErrors('email');

    Password::shouldReceive('reset')
        ->once()
        ->andReturn(Password::INVALID_TOKEN);

    $this->post(route('password.store'), [
        'token' => 'invalid-token',
        'email' => 'owner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    $company = Company::factory()->create();
    $user = User::factory()->forCompany($company)->owner()->inactive()->create([
        'email' => 'branch-test@example.com',
        'company_id' => null,
        'status' => UserStatus::INACTIVE,
    ]);

    $this->artisan('maintenance:test-notification', [
        '--email' => $user->email,
        '--queue' => true,
    ])->assertSuccessful();

    expect($user->fresh()->company_id)->toBe($company->id)
        ->and($user->fresh()->status)->toBe(UserStatus::ACTIVE);
});
