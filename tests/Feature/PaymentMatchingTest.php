<?php

declare(strict_types=1);

use App\Models\BankTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
});

test('matches transaction by order number in description', function (): void {
    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'draft',
        'payment_status' => 'unpaid',
    ]);

    BankTransaction::factory()->create([
        'description'  => 'Payment for ORD-2026-0001',
        'amount'       => 10000,
        'is_processed' => false,
    ]);

    app(PaymentMatchingService::class)->match();

    expect(Payment::where('order_id', $order->id)->exists())->toBeTrue();
});

test('leaves unrecognized transactions unmatched but marks processed', function (): void {
    BankTransaction::factory()->create([
        'description'  => 'random payment text',
        'is_processed' => false,
    ]);

    app(PaymentMatchingService::class)->match();

    expect(Payment::count())->toBe(0);
    expect(BankTransaction::first()->is_processed)->toBeTrue();
});

test('does not create duplicate bank transaction for same external_id', function (): void {
    BankTransaction::factory()->create(['external_id' => 'TX-001', 'amount' => 5000]);

    BankTransaction::firstOrCreate(
        ['external_id' => 'TX-001'],
        ['amount' => 9999, 'description' => '', 'transaction_date' => now()->toDateString(), 'is_processed' => false]
    );

    expect(BankTransaction::count())->toBe(1);
    expect((int) BankTransaction::first()->getRawOriginal('amount'))->toBe(5000);
});

test('updates order payment_status after matching', function (): void {
    $order = Order::create([
        'number'           => 'ORD-2026-0002',
        'manager_id'       => $this->admin->id,
        'status'           => 'draft',
        'payment_status'   => 'unpaid',
        'total_calculated' => 10000,
    ]);

    BankTransaction::factory()->create([
        'description'  => 'Transfer ORD-2026-0002',
        'amount'       => 10000,
        'is_processed' => false,
    ]);

    app(PaymentMatchingService::class)->match();

    expect($order->fresh()->payment_status)->toBe('paid');
});

test('findOrderByDescription handles flexible number formats', function (): void {
    $order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'draft',
        'payment_status' => 'unpaid',
    ]);

    $service = app(PaymentMatchingService::class);

    expect($service->findOrderByDescription('Оплата ORD 2026 0001'))->not->toBeNull();
    expect($service->findOrderByDescription('no number here'))->toBeNull();
});
