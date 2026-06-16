<?php

declare(strict_types=1);

use App\Models\DesignFile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('designs');

    $this->admin    = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $this->manager  = User::factory()->create(['role' => 'manager', 'must_change_password' => false]);
    $this->designer = User::factory()->create(['role' => 'designer', 'must_change_password' => false]);

    $this->order = Order::create([
        'number'         => 'ORD-2026-0001',
        'manager_id'     => $this->admin->id,
        'status'         => 'draft',
        'payment_status' => 'unpaid',
    ]);

    $this->item = $this->order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => 'Card',
        'quantity'         => 1,
        'price_calculated' => 0,
        'sort_order'       => 1,
    ]);
});

// ─── Upload ──────────────────────────────────────────────────────────────────

test('admin can upload a design file', function (): void {
    $file = UploadedFile::fake()->create('design.pdf', 500, 'application/pdf');

    $this->actingAs($this->admin)
        ->post(route('design-files.store'), [
            'file'          => $file,
            'order_item_id' => $this->item->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('design_files', [
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'design.pdf',
    ]);

    Storage::disk('designs')->assertExists(
        DesignFile::where('order_item_id', $this->item->id)->value('path')
    );
});

test('manager can upload a design file', function (): void {
    $file = UploadedFile::fake()->create('layout.pdf', 200, 'application/pdf');

    $this->actingAs($this->manager)
        ->post(route('design-files.store'), [
            'file'          => $file,
            'order_item_id' => $this->item->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('design_files', [
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->manager->id,
    ]);
});

test('designer assigned to item can upload a design file', function (): void {
    $this->item->customItemDetail()->create([
        'format_id'           => null,
        'paper_id'            => null,
        'actual_quantity'     => 1,
        'print_quantity'      => 1,
        'units_per_sheet'     => 1,
        'designer_id'         => $this->designer->id,
        'paper_delivery_cost' => 0,
    ]);

    $file = UploadedFile::fake()->create('art.png', 100, 'image/png');

    $this->actingAs($this->designer)
        ->post(route('design-files.store'), [
            'file'          => $file,
            'order_item_id' => $this->item->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('design_files', ['order_item_id' => $this->item->id]);
});

test('unassigned designer cannot upload a design file', function (): void {
    $file = UploadedFile::fake()->create('art.png', 100, 'image/png');

    $this->actingAs($this->designer)
        ->post(route('design-files.store'), [
            'file'          => $file,
            'order_item_id' => $this->item->id,
        ])
        ->assertForbidden();
});

test('upload validates file type', function (): void {
    $file = UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream');

    $this->actingAs($this->admin)
        ->post(route('design-files.store'), [
            'file'          => $file,
            'order_item_id' => $this->item->id,
        ])
        ->assertSessionHasErrors('file');
});

test('upload requires order_item_id', function (): void {
    $file = UploadedFile::fake()->create('design.pdf', 100, 'application/pdf');

    $this->actingAs($this->admin)
        ->post(route('design-files.store'), ['file' => $file])
        ->assertSessionHasErrors('order_item_id');
});

// ─── Download ────────────────────────────────────────────────────────────────

test('admin can download a design file', function (): void {
    Storage::disk('designs')->put('1/1/test.pdf', 'content');

    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'design.pdf',
        'path'          => '1/1/test.pdf',
        'size_bytes'    => 7,
    ]);

    $this->actingAs($this->admin)
        ->get(route('design-files.download', $designFile))
        ->assertOk();
});

test('designer assigned to item can download its file', function (): void {
    $this->item->customItemDetail()->create([
        'format_id'           => null,
        'paper_id'            => null,
        'actual_quantity'     => 1,
        'print_quantity'      => 1,
        'units_per_sheet'     => 1,
        'designer_id'         => $this->designer->id,
        'paper_delivery_cost' => 0,
    ]);

    Storage::disk('designs')->put('1/1/art.pdf', 'content');

    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'art.pdf',
        'path'          => '1/1/art.pdf',
        'size_bytes'    => 7,
    ]);

    $this->actingAs($this->designer)
        ->get(route('design-files.download', $designFile))
        ->assertOk();
});

test('unassigned designer cannot download a design file', function (): void {
    Storage::disk('designs')->put('1/1/secret.pdf', 'content');

    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'secret.pdf',
        'path'          => '1/1/secret.pdf',
        'size_bytes'    => 7,
    ]);

    $this->actingAs($this->designer)
        ->get(route('design-files.download', $designFile))
        ->assertForbidden();
});

test('download returns 404 when file missing from storage', function (): void {
    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'gone.pdf',
        'path'          => 'nonexistent/gone.pdf',
        'size_bytes'    => 100,
    ]);

    $this->actingAs($this->admin)
        ->get(route('design-files.download', $designFile))
        ->assertNotFound();
});

// ─── Delete ───────────────────────────────────────────────────────────────────

test('admin can delete any design file', function (): void {
    Storage::disk('designs')->put('1/1/file.pdf', 'data');

    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->manager->id,
        'original_name' => 'file.pdf',
        'path'          => '1/1/file.pdf',
        'size_bytes'    => 4,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('design-files.destroy', $designFile))
        ->assertRedirect();

    $this->assertDatabaseMissing('design_files', ['id' => $designFile->id]);
    Storage::disk('designs')->assertMissing('1/1/file.pdf');
});

test('uploader can delete their own file', function (): void {
    Storage::disk('designs')->put('1/1/own.pdf', 'data');

    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->manager->id,
        'original_name' => 'own.pdf',
        'path'          => '1/1/own.pdf',
        'size_bytes'    => 4,
    ]);

    $this->actingAs($this->manager)
        ->delete(route('design-files.destroy', $designFile))
        ->assertRedirect();

    $this->assertDatabaseMissing('design_files', ['id' => $designFile->id]);
});

test('non-uploader non-admin cannot delete a file', function (): void {
    $designFile = DesignFile::create([
        'order_item_id' => $this->item->id,
        'uploaded_by'   => $this->admin->id,
        'original_name' => 'protected.pdf',
        'path'          => '1/1/protected.pdf',
        'size_bytes'    => 4,
    ]);

    $this->actingAs($this->manager)
        ->delete(route('design-files.destroy', $designFile))
        ->assertForbidden();
});
