<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFormatRequest;
use App\Http\Requests\Admin\UpdateFormatRequest;
use App\Models\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FormatsController extends Controller
{
    public function index(): View
    {
        return view('admin.formats.index');
    }

    public function store(StoreFormatRequest $request): RedirectResponse
    {
        Format::create($request->validated());

        return back()->with('success', 'Format created.');
    }

    public function update(UpdateFormatRequest $request, Format $format): RedirectResponse
    {
        $format->update($request->validated());

        return back()->with('success', "{$format->name} updated.");
    }

    public function archive(Format $format): RedirectResponse
    {
        $format->update(['archived_at' => now(), 'is_active' => false]);

        return back()->with('success', "{$format->name} archived.");
    }

    public function restore(Format $format): RedirectResponse
    {
        $format->update(['archived_at' => null, 'is_active' => true]);

        return back()->with('success', "{$format->name} restored.");
    }
}
