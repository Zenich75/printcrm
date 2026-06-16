<?php

use App\Models\User;
use Laravel\Fortify\Features;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/orders'); // Fortify home, orders route created in Phase 6

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('blocks user with must_change_password from other pages', function () {
    $user = User::factory()->create(['must_change_password' => true]);

    $this->actingAs($user)
        ->get(route('orders.index'))
        ->assertRedirect(route('password.change'));
});

test('clears must_change_password after setting new password', function () {
    $user = User::factory()->create(['must_change_password' => true]);

    \Livewire\Livewire::actingAs($user)
        ->test(\App\Livewire\Auth\ChangePassword::class)
        ->set('newPassword', 'newpassword1')
        ->set('newPasswordConfirmation', 'newpassword1')
        ->call('save');

    expect($user->fresh()->must_change_password)->toBeFalse();
});

test('forbids designer from admin routes', function () {
    $this->actingAs(User::factory()->designer()->create())
        ->get(route('admin.products.index'))
        ->assertForbidden();
});

test('forbids manager from admin catalog', function () {
    $this->actingAs(User::factory()->manager()->create())
        ->get(route('admin.products.index'))
        ->assertForbidden();
});

test('allows admin to access admin catalog', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.products.index'))
        ->assertOk();
});