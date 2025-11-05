<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Throwable;

class POSController extends Controller
{
    public function index()
    {
        $menu = Menu::all();
        return view('pos', compact('menu'));
    }

    public function checkout(Request $request)
    {
        try {
            Log::info('=== CHECKOUT START ===', ['data' => $request->all()]);

            $cart = $request->cart ?? [];
            $discountType = $request->discount_type ?? 'none';
            $paymentType = strtolower($request->payment_type ?? 'cash');
            $cashTendered = (float) ($request->cash_tendered ?? 0);

            if (empty($cart)) {
                return response()->json(['success' => false, 'message' => 'Cart is empty']);
            }

            // calculate subtotal
            $subtotal = 0;
            foreach ($cart as $item) {
                $subtotal += $item['price'] * $item['qty'];
            }

            // compute vat and discount
            $vat = $subtotal * 0.12;
            $discount = 0;
            if (in_array($discountType, ['senior', 'pwd'])) {
                $discount = $subtotal * 0.20;
            }

            $total = ($subtotal + $vat) - $discount;

            // validate payment
            $isCashPayment = $paymentType === 'cash';

            if ($isCashPayment && $cashTendered < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient cash tendered!'
                ]);
            }

            $change = $isCashPayment ? $cashTendered - $total : 0;

            DB::beginTransaction();

            $transactionCode = $this->generateTransactionCode();

            $transaction = Transaction::create([
                'code' => $transactionCode,
                'user_id' => $request->user()?->id,
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total_amount' => $total,
                'cash_tendered' => $isCashPayment ? $cashTendered : 0,
                'change_due' => $change,
                'payment_type' => strtoupper($paymentType),
            ]);

            foreach ($cart as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'menu_id' => $item['id'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['qty'],
                ]);

                $menu = Menu::find($item['id']);
                if ($menu) {
                    $menu->stock = max(0, $menu->stock - $item['qty']);
                    $menu->save();
                }
            }

            $transaction->load(['items.menu', 'user']);

            DB::commit();

            Log::info('Transaction saved', [
                'id' => $transaction->id,
                'code' => $transactionCode,
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total' => $total,
                'cash_tendered' => $isCashPayment ? $cashTendered : 0,
                'change' => $change
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Checkout successful!',
                'transaction' => $this->formatTransactionForReceipt($transaction),
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total' => $total,
                'change' => $change
            ]);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Checkout failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Checkout failed: ' . $e->getMessage()]);
        }
    }

    public function lastReceipt(Request $request)
    {
        $query = Transaction::with(['items.menu', 'user'])->orderByDesc('created_at');

        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        }

        $transaction = $query->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'No transactions found'], 404);
        }

        return response()->json([
            'success' => true,
            'transaction' => $this->formatTransactionForReceipt($transaction),
        ]);
    }

    protected function generateTransactionCode(): string
    {
        $prefix = 'TRX-' . Carbon::now()->format('Ymd') . '-';

        do {
            $code = $prefix . strtoupper(Str::random(4));
        } while (Transaction::where('code', $code)->exists());

        return $code;
    }

    protected function formatTransactionForReceipt(Transaction $transaction): array
    {
        $transaction->loadMissing(['items.menu', 'user']);

        return [
            'id' => $transaction->id,
            'code' => $transaction->code,
            'cashier' => $transaction->user->name ?? null,
            'created_at' => $transaction->created_at?->toIso8601String(),
            'subtotal' => (float) $transaction->subtotal,
            'vat' => (float) $transaction->vat,
            'discount' => (float) $transaction->discount,
            'total' => (float) $transaction->total_amount,
            'payment_type' => $transaction->payment_type,
            'cash_tendered' => (float) ($transaction->cash_tendered ?? 0),
            'change_due' => (float) ($transaction->change_due ?? 0),
            'items' => $transaction->items->map(function (TransactionItem $item) {
                return [
                    'name' => $item->menu->name ?? 'Item',
                    'quantity' => (int) $item->quantity,
                    'price' => (float) $item->price,
                    'subtotal' => (float) $item->subtotal,
                ];
            })->values()->all(),
        ];
    }
}
