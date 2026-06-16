<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateServiceRequest;
use App\Http\Requests\Admin\UpdateTemplateServiceRequest;
use App\Models\OrderItem;
use App\Models\TemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TemplateServicesController extends Controller
{
    public function index(): View
    {
        return view('admin.template-services.index');
    }

    public function store(StoreTemplateServiceRequest $request): RedirectResponse
    {
        TemplateService::create($request->validated());

        return back()->with('success', 'Template service created.');
    }

    public function update(UpdateTemplateServiceRequest $request, TemplateService $templateService): RedirectResponse
    {
        $templateService->update($request->validated());

        return back()->with('success', "{$templateService->name} updated.");
    }

    public function archive(TemplateService $templateService): RedirectResponse
    {
        $templateService->update(['archived_at' => now(), 'is_active' => false]);

        OrderItem::where('template_service_id', $templateService->id)->update(['is_archived_snapshot' => true]);

        return back()->with('success', "{$templateService->name} archived.");
    }

    public function restore(TemplateService $templateService): RedirectResponse
    {
        $templateService->update(['archived_at' => null, 'is_active' => true]);

        return back()->with('success', "{$templateService->name} restored.");
    }
}
