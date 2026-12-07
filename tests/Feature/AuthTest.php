<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('guests are redirected to login from protected routes', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/businesses/create')->assertRedirect('/login');
});

test('user can register and is redirected to dashboard', function () {
    $response = $this->post('/register', [
        'name' => 'Aarav Mehta',
        'email' => 'aarav@example.com',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();

    $user = User::where('email', 'aarav@example.com')->first();
    expect($user)->not->toBeNull()
        ->and(Hash::check('SecurePass123!', $user->password))->toBeTrue();
});

test('duplicate email registration is prevented', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->post('/register', [
        'name' => 'Another User',
        'email' => 'existing@example.com',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user can login and logout', function () {
    $user = User::factory()->create([
        'password' => Hash::make('MyPassword123!'),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'MyPassword123!',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

test('login is throttled after repeated failed attempts', function () {
    $user = User::factory()->create([
        'password' => Hash::make('CorrectPass123!'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Too many login attempts');
});

test('user can request password reset and reset password', function () {
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHas('status');

    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecurePass123!',
        'password_confirmation' => 'NewSecurePass123!',
    ])->assertRedirect('/login');

    expect(Hash::check('NewSecurePass123!', $user->fresh()->password))->toBeTrue();
});

