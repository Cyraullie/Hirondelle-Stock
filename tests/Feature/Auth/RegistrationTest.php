<?php

test('registration page is not accessible', function () {
    $this->get('/register')->assertNotFound();
});

test('users cannot register through the registration endpoint', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertDatabaseMissing('users', [
        'email' => 'test@example.com',
    ]);
});