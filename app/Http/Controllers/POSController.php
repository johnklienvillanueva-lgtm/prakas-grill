<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;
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
        // Step 1: Log everything that comes in
        Log::info('=== CHECKOUT START ===');
        Log::info('Request data:', $request->all());

        try {
            // Step 2: Check if cart exists
            if (!$request->has('cart')) {
                Log::error('No cart in request');
                return response()->json([
                    'success' => false, 
                    'message' => 'No cart data sent',
                    'debug' => 'cart key missing'
                ]);
            }

            $cart = $request->cart;
            Log::info('Cart received:', ['cart' => $cart]);

            // Step 3: Check if cart is empty
            if (empty($cart)) {
                Log::error('Cart is empty');
                return response()->json([
                    'success' => false, 
                    'message' => 'Cart is empty',
                    'debug' => 'cart array empty'
                ]);
            }

            // Step 4: Process each item
            foreach ($cart as $index => $item) {
                Log::info("Processing item $index:", ['item' => $item]);

                // Check item structure
                if (!isset($item['id'])) {
                    Log::error("Item $index missing id");
                    return response()->json([
                        'success' => false,
                        'message' => 'Item missing id',
                        'debug' => "item $index structure: " . json_encode($item)
                    ]);
                }

                if (!isset($item['qty'])) {
                    Log::error("Item $index missing qty");
                    return response()->json([
                        'success' => false,
                        'message' => 'Item missing qty',
                        'debug' => "item $index structure: " . json_encode($item)
                    ]);
                }

                // Find menu item
                $menu = Menu::find($item['id']);
                
                if (!$menu) {
                    Log::error("Menu not found", ['id' => $item['id']]);
                    return response()->json([
                        'success' => false,
                        'message' => "Menu item not found: {$item['id']}",
                        'debug' => 'menu_id does not exist in database'
                    ]);
                }

                Log::info("Menu found:", [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'current_stock' => $menu->stock,
                    'requested_qty' => $item['qty']
                ]);

                // Check stock
                if ($menu->stock < $item['qty']) {
                    Log::error("Insufficient stock", [
                        'menu' => $menu->name,
                        'available' => $menu->stock,
                        'requested' => $item['qty']
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => "Not enough stock for {$menu->name}",
                        'debug' => "stock: {$menu->stock}, requested: {$item['qty']}"
                    ]);
                }

                // Update stock
                $oldStock = $menu->stock;
                $menu->stock -= $item['qty'];
                $menu->save();

                Log::info("Stock updated:", [
                    'menu' => $menu->name,
                    'old_stock' => $oldStock,
                    'new_stock' => $menu->stock
                ]);
            }

            Log::info('=== CHECKOUT SUCCESS ===');
            return response()->json([
                'success' => true, 
                'message' => 'Checkout successful'
            ]);

        } catch (\Exception $e) {
            Log::error('=== CHECKOUT EXCEPTION ===');
            Log::error('Exception message: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Checkout error',
                'debug' => $e->getMessage()
            ], 500);
        }
    }
}