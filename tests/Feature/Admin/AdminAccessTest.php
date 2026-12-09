<?php

use App\Models\User;

test('guests are redirected to the login page', function (string $route, array $parameters) {
    $this->get(route($route, $parameters))->assertRedirect(route('login'));
})->with([
    'dashboard' => ['dashboard', []],
    'users' => ['admin.users.index', []],
    'user' => ['admin.users.show', ['00000000-0000-4000-8000-000000000001']],
    'audit' => ['admin.audit.index', []],
]);

test('accounts that are not admin or manager are forbidden', function (string $route, array $parameters) {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)->get(route($route, $parameters))->assertForbidden();
})->with([
    'dashboard' => ['dashboard', []],
    'users' => ['admin.users.index', []],
    'user' => ['admin.users.show', ['00000000-0000-4000-8000-000000000001']],
    'audit' => ['admin.audit.index', []],
]);

test('admins and managers can open the audit page', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('admin.audit.index'))->assertOk();
})->with(['admin', 'manager']);

test('there is no public registration, Google login, billing or mobile API', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/auth/google/redirect', '/billing', '/api/user', '/api/events', '/support']);

test('registration cannot be posted either', function () {
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertNotFound();
});

test('the login page does not offer sign up or Google', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Google')
        ->assertDontSee(__('Sign up'));
});

test('the panel is branded as Ora Run Admin', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.audit.index'))
        ->assertOk()
        ->assertSee('Ora Run Admin');
});
