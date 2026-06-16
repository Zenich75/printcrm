<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomServicePriceRequest;
use App\Http\Requests\Admin\StoreCustomServiceRequest;
use App\Http\Requests\Admin\UpdateCustomServiceRequest;
use App\Models\CustomService;
use App\Models\CustomServicePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomServicesController extends Controller
{
    public function index(): View
    {
        return view('admin.custom-services.index');
    }

    public function store(StoreCustomServiceRequest $request): RedirectResponse
    {
        CustomService::create($request->validated());

        return back()->with('success', 'Custom service created.');
    }

    public function update(UpdateCustomServiceRequest $request, CustomService $customService): RedirectResponse
    {
        $customService->update($request->validated());

        return back()->with('success', "{$customService->name} updated.");
    }

    public function archive(CustomService $customService): RedirectResponse
    {
        $customService->update(['archived_at' => now(), 'is_active' => false]);

        return back()->with('success', "{$customService->name} archived.");
    }

    public function restore(CustomService $customService): RedirectResponse
    {
        $customService->update(['archived_at' => null, 'is_active' => true]);

        return back()->with('success', "{$customService->name} restored.");
    }

    public function storePrice(StoreCustomServicePriceRequest $request, CustomService $customService): RedirectResponse
    {
        $customService->prices()->create($request->validated());

        return back()->with('success', 'Price added.');
    }

    public function destroyPrice(CustomService $customService, CustomServicePrice $price): RedirectResponse
    {
        $price->delete();

        return back()->with('success', 'Price removed.');
    }
}
