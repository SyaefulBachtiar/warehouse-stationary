<?php

use App\Filament\Admin\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('users table contains both username and email columns', function () {
    expect(Schema::hasColumn('users', 'username'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'email'))->toBeTrue();
});

test('login page displays username field instead of email field', function () {
    $response = $this->get('/admin/login');

    $response->assertOk();
    $response->assertSee('Username');
    $response->assertDontSee('Alamat email');
});

test('user can login using username and password', function () {
    $user = User::factory()->create([
        'username' => 'gudang_akti',
        'email' => 'gudang@akti.ac.id',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'gudang_akti',
            'password' => 'secret123',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

test('user cannot login using email address instead of username', function () {
    User::factory()->create([
        'username' => 'gudang_akti',
        'email' => 'gudang@akti.ac.id',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'gudang@akti.ac.id',
            'password' => 'secret123',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['username']);

    $this->assertGuest();
});

test('user cannot login with wrong password', function () {
    User::factory()->create([
        'username' => 'gudang_akti',
        'email' => 'gudang@akti.ac.id',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'gudang_akti',
            'password' => 'wrong-password',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['username']);

    $this->assertGuest();
});
