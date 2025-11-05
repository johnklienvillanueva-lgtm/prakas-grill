<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use App\Models\Menu;

class CheckoutController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // ✅ Validate request
        $validated = $request->validate([
            'subtotal' => 'required|numeric|min:0',
            'vat' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'cash_tendered' => 'required|numeric|min:0',
            'payment_type' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.subtotal' => 'required|numeric|min:0',
        ]);

        $paymentType = strtolower($validated['payment_type']);

        if (in_array($paymentType, ['cash', 'gcash'], true) && $validated['cash_tendered'] < $validated['total_amount']) {
            return response()->json([
                'error' => ucfirst($paymentType) . ' payment must cover the total amount.',
            ], 422);
        }

        $validated['payment_type'] = strtoupper($paymentType);

        try {
            DB::beginTransaction();

            // ✅ Create transaction
            $transaction = Transaction::create([
                'code' => 'TRX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'user_id' => auth()->id(),
                ...$validated,
                'change_due' => $validated['cash_tendered'] - $validated['total_amount'],
            ]);

            // ✅ Handle each item
            foreach ($validated['items'] as $item) {
                $menu = Menu::findOrFail($item['menu_id']);

                if ($menu->stock < $item['quantity']) {
                    throw new \Exception("Not enough stock for {$menu->name}");
                }

                // Decrease stock
                $menu->decrement('stock', $item['quantity']);

                // Save item
                $transaction->items()->create($item);
            }

            DB::commit();

            // ✅ Return success JSON
            return response()->json([
                'message' => 'Checkout successful',
                'transaction' => [
                    'id' => $transaction->id,
                    'code' => $transaction->code,
                    'user' => [
                        'id' => $transaction->user->id,
                        'name' => $transaction->user->name,
                    ],
                    'totals' => [
                        'subtotal' => $transaction->subtotal,
                        'vat' => $transaction->vat,
                        'discount' => $transaction->discount,
                        'total' => $transaction->total_amount,
                        'change_due' => $transaction->change_due,
                    ],
                    'payment_type' => $transaction->payment_type,
                    'items' => $transaction->items()->get(['menu_id', 'quantity', 'price', 'subtotal']),
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            // ✅ Fix: always use the actual exception message
            return response()->json([
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
