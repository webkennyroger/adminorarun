<?php

// Contas do painel são criadas por um admin; não há cadastro público na web.
test('registration screen is not available', function () {
    $this->get('/register')->assertNotFound();
});

test('public registration cannot create users on the web', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});

test('google web login is not available and login page has no google or sign up options', function () {
    $this->get('/auth/google/redirect')->assertNotFound();
    $this->get('/auth/google/callback')->assertNotFound();

    $this->get('/login')
        ->assertOk()
        ->assertDontSee('Google')
        ->assertDontSee('Registrar-se')
        ->assertDontSee('Sign up');
});
