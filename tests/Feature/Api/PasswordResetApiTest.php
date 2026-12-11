<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('authenticated user can update their password via api', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->putJson('/api/user/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertStatus(200);

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('updating password via api requires the correct current password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->putJson('/api/user/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['current_password']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('updating password via api requires guests to be rejected', function () {
    $response = $this->putJson('/api/user/password', [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $response->assertStatus(401);
});

test('forgot password sends the reset link to a registered email', function () {
    Notification::fake();
    $user = User::factory()->create();

    $response = $this->postJson('/api/forgot-password', ['email' => $user->email]);

    $response->assertOk()->assertJsonStructure(['status']);
    Notification::assertSentTo($user, ResetPassword::class);
});

test('forgot password answers an unknown email exactly like a known one', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->postJson('/api/forgot-password', ['email' => $user->email]);
    $unknown = $this->postJson('/api/forgot-password', ['email' => 'nao-existe@example.com']);

    $unknown->assertOk();
    expect($unknown->json())->toBe($known->json());
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
    Notification::assertNothingSentTo(new AnonymousNotifiable);
});

test('forgot password does not reveal a throttled reset request', function () {
    Notification::fake();
    $user = User::factory()->create();

    $first = $this->postJson('/api/forgot-password', ['email' => $user->email]);
    $second = $this->postJson('/api/forgot-password', ['email' => $user->email]);

    $second->assertOk();
    expect($second->json())->toBe($first->json());
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

test('forgot password does not fail with 500 when the mailer breaks', function () {
    $user = User::factory()->create();
    $known = $this->postJson('/api/forgot-password', ['email' => 'nao-existe@example.com']);

    Password::shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('smtp down'));
    Log::spy();

    $response = $this->postJson('/api/forgot-password', ['email' => $user->email]);

    $response->assertOk();
    expect($response->json())->toBe($known->json());
    Log::shouldHaveReceived('error')->once();
});

test('forgot password still validates the email field', function (array $payload) {
    $this->postJson('/api/forgot-password', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
})->with([
    'invalid' => [['email' => 'not-an-email']],
    'missing' => [[]],
]);
