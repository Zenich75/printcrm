<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaperRequest;
use App\Http\Requests\Admin\UpdatePaperRequest;
use App\Models\Paper;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PapersController extends Controller
{
    public function index(): View
    {
        return view('admin.papers.index');
    }

    public function store(StorePaperRequest $request): RedirectResponse
    {
        Paper::create($request->validated());

        return back()->with('success', 'Paper created.');
    }

    public function update(UpdatePaperRequest $request, Paper $paper): RedirectResponse
    {
        $paper->update($request->validated());

        return back()->with('success', "{$paper->name} updated.");
    }

    public function archive(Paper $paper): RedirectResponse
    {
        $paper->update(['archived_at' => now(), 'is_active' => false]);

        return back()->with('success', "{$paper->name} archived.");
    }

    public function restore(Paper $paper): RedirectResponse
    {
        $paper->update(['archived_at' => null, 'is_active' => true]);

        return back()->with('success', "{$paper->name} restored.");
    }
}
