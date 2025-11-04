<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            $paymentType = $request->payment_type ?? 'cash';
            $cashTendered = $request->cash_tendered ?? 0;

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
            if ($cashTendered < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient cash tendered!'
                ]);
            }

            $change = $cashTendered - $total;

            DB::beginTransaction();

            $transaction = Transaction::create([
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total_amount' => $total,
                'cash_tendered' => $cashTendered,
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

            DB::commit();

            Log::info('Transaction saved', [
                'id' => $transaction->id,
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total' => $total,
                'cash_tendered' => $cashTendered,
                'change' => $change
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Checkout successful!',
                'subtotal' => $subtotal,
                'vat' => $vat,
                'discount' => $discount,
                'total' => $total,
                'change' => $change
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Checkout failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Checkout failed: ' . $e->getMessage()]);
        }
    }
}
