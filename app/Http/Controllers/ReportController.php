<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $sales = $this->filteredTransactions($request)
            ->with('items.menu')
            ->latest()
            ->get();

        $totals = [
            'subtotal' => $sales->sum('subtotal'),
            'vat' => $sales->sum('vat'),
            'discount' => $sales->sum('discount'),
            'total' => $sales->sum('total_amount'),
        ];

        $filters = [
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'payment' => $request->input('payment', 'all'),
        ];

        $dailySeries = $sales
            ->groupBy(fn ($sale) => optional($sale->created_at)->format('Y-m-d'))
            ->sortKeys()
            ->map(fn ($group) => [
                'total' => (float) $group->sum('total_amount'),
                'orders' => $group->count(),
            ]);

        $paymentSeries = $sales
            ->groupBy(fn ($sale) => strtoupper($sale->payment_type ?? 'CASH'))
            ->map(fn ($group) => (float) $group->sum('total_amount'))
            ->sortKeys();

        $orderCount = $sales->count();

        $analytics = [
            'daily' => [
                'labels' => $dailySeries->keys()->values()->toArray(),
                'totals' => $dailySeries->pluck('total')->values()->toArray(),
                'orders' => $dailySeries->pluck('orders')->values()->toArray(),
            ],
            'payment' => [
                'labels' => $paymentSeries->keys()->values()->toArray(),
                'totals' => $paymentSeries->values()->toArray(),
            ],
            'order_count' => $orderCount,
            'average_ticket' => $orderCount > 0 ? $totals['total'] / $orderCount : 0,
        ];

        return view('report', compact('sales', 'totals', 'filters', 'analytics'));
    }

    public function clear()
    {
        Schema::disableForeignKeyConstraints();

        TransactionItem::truncate();
        Transaction::truncate();

        Schema::enableForeignKeyConstraints();

        return response()->json(['message' => 'All sales cleared successfully']);
    }

    public function export(Request $request)
    {
        $filename = 'sales-report-' . now()->format('Ymd_His') . '.csv';
        $sales = $this->filteredTransactions($request)
            ->with('items.menu')
            ->latest()
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($sales) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Payment Type', 'Items', 'Subtotal', 'VAT', 'Discount', 'Total']);

            foreach ($sales as $transaction) {
                $items = $transaction->items->map(function ($item) {
                    $name = $item->menu->name ?? 'Item';
                    return "{$name} x{$item->quantity}";
                })->implode('; ');

                fputcsv($handle, [
                    $transaction->created_at?->format('Y-m-d H:i:s'),
                    strtoupper($transaction->payment_type ?? 'CASH'),
                    $items,
                    number_format($transaction->subtotal, 2, '.', ''),
                    number_format($transaction->vat, 2, '.', ''),
                    number_format($transaction->discount, 2, '.', ''),
                    number_format($transaction->total_amount, 2, '.', ''),
                ]);
            }

            // Append totals row
            fputcsv($handle, []); // blank line
            fputcsv($handle, [
                'Totals',
                '',
                '',
                number_format($sales->sum('subtotal'), 2, '.', ''),
                number_format($sales->sum('vat'), 2, '.', ''),
                number_format($sales->sum('discount'), 2, '.', ''),
                number_format($sales->sum('total_amount'), 2, '.', ''),
            ]);

            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }

    protected function filteredTransactions(Request $request)
    {
        return Transaction::query()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when(
                $request->filled('payment') && $request->payment !== 'all',
                fn ($q) => $q->where('payment_type', strtoupper($request->payment))
            );
    }
}
