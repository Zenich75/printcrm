<?php

declare(strict_types=1);

namespace App\Livewire\Payroll;

use App\Models\DesignerPayroll;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Component;

class PayrollReport extends Component
{
    public ?int $designerIdFilter = null;

    public string $periodFilter = '';

    public function applyFilters(): void
    {
        // Re-render triggered automatically by property updates; this action
        // exists so the blade can wire:click="applyFilters" explicitly.
    }

    public function render(): View
    {
        $records = DesignerPayroll::with(['designer:id,name', 'orderItem:id,name_snapshot,order_id'])
            ->when($this->designerIdFilter, fn ($q) => $q->where('designer_id', $this->designerIdFilter))
            ->when($this->periodFilter, fn ($q) => $q->where('period', $this->periodFilter))
            ->get();

        $grouped = $records
            ->groupBy('designer_id')
            ->map(fn ($rows) => [
                'designer' => $rows->first()->designer,
                'total'    => (int) $rows->sum(fn ($r) => $r->getRawOriginal('amount')),
                'items'    => $rows,
            ])
            ->values();

        $designers = User::where('role', 'designer')->orderBy('name')->get(['id', 'name']);

        return view('livewire.payroll.report', compact('grouped', 'designers'));
    }
}
