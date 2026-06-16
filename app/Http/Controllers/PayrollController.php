<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DesignerPayroll;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['designer_id', 'period']);

        $query = DesignerPayroll::with(['designer:id,name', 'orderItem:id,name_snapshot,order_id'])
            ->when($request->designer_id, fn ($q, $v) => $q->where('designer_id', $v))
            ->when($request->period, fn ($q, $v) => $q->where('period', $v));

        $records = $query->get();

        $grouped = $records
            ->groupBy('designer_id')
            ->map(fn ($rows) => [
                'designer' => $rows->first()->designer,
                'total'    => (int) $rows->sum(fn ($r) => $r->getRawOriginal('amount')),
                'items'    => $rows,
            ])
            ->values();

        $designers = User::where('role', 'designer')->orderBy('name')->get(['id', 'name']);

        return view('livewire.payroll.payroll-report', compact('grouped', 'designers', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = DesignerPayroll::with(['designer', 'orderItem.order'])
            ->when($request->designer_id, fn ($q, $v) => $q->where('designer_id', $v))
            ->when($request->period, fn ($q, $v) => $q->where('period', $v))
            ->get();

        $filename = 'payroll-' . ($request->period ?? now()->format('Y-m')) . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $fp = fopen('php://output', 'w');
            fputcsv($fp, ['Designer', 'Period', 'Order', 'Item', 'Amount (UAH)']);
            foreach ($rows as $row) {
                fputcsv($fp, [
                    $row->designer->name,
                    $row->period,
                    $row->orderItem->order->number ?? '',
                    $row->orderItem->name_snapshot,
                    number_format($row->getRawOriginal('amount') / 100, 2),
                ]);
            }
            fclose($fp);
        }, $filename);
    }
}
