<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin    = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager  = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $this->designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);
});

test('admin can view clients index', function (): void {
    $this->actingAs($this->admin)
        ->get(route('clients.index'))
        ->assertOk();
});

test('manager can view clients index', function (): void {
    $this->actingAs($this->manager)
        ->get(route('clients.index'))
        ->assertOk();
});

test('designer cannot view clients index', function (): void {
    $this->actingAs($this->designer)
        ->get(route('clients.index'))
        ->assertForbidden();
});

test('admin can create a client via livewire', function (): void {
    Livewire\Livewire::actingAs($this->admin)
        ->test(\App\Livewire\Clients\ClientForm::class)
        ->call('openForm')
        ->set('name', 'Acme Corp')
        ->set('company', 'Acme LLC')
        ->set('phone', '+380501234567')
        ->set('email', 'acme@example.com')
        ->call('save');

    $this->assertDatabaseHas('clients', [
        'name'    => 'Acme Corp',
        'company' => 'Acme LLC',
        'phone'   => '+380501234567',
        'email'   => 'acme@example.com',
    ]);
});

test('admin can edit a client via livewire', function (): void {
    $client = Client::factory()->create(['name' => 'Old Name']);

    Livewire\Livewire::actingAs($this->admin)
        ->test(\App\Livewire\Clients\ClientForm::class)
        ->call('openForm', $client->id)
        ->set('name', 'New Name')
        ->call('save');

    expect($client->refresh()->name)->toBe('New Name');
});

test('manager can delete a client with no orders', function (): void {
    $client = Client::factory()->create();

    Livewire\Livewire::actingAs($this->manager)
        ->test(\App\Livewire\Clients\ClientList::class)
        ->call('delete', $client->id);

    $this->assertDatabaseMissing('clients', ['id' => $client->id]);
});

test('client with orders cannot be deleted', function (): void {
    $client = Client::factory()->create();
    Order::create([
        'number'         => 'ORD-001',
        'manager_id'     => $this->admin->id,
        'client_id'      => $client->id,
        'status'         => 'draft',
        'payment_status' => 'unpaid',
    ]);

    Livewire\Livewire::actingAs($this->admin)
        ->test(\App\Livewire\Clients\ClientList::class)
        ->call('delete', $client->id);

    $this->assertDatabaseHas('clients', ['id' => $client->id]);
});

test('client list search filters by name', function (): void {
    Client::factory()->create(['name' => 'Searchable Corp']);
    Client::factory()->create(['name' => 'Other Company']);

    Livewire\Livewire::actingAs($this->manager)
        ->test(\App\Livewire\Clients\ClientList::class)
        ->set('search', 'Searchable')
        ->assertSee('Searchable Corp')
        ->assertDontSee('Other Company');
});
