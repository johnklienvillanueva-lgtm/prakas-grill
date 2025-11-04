<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;

class ReportController extends Controller
{
    public function index()
    {
        $sales = Transaction::with('items.menu')->latest()->get();
        return view('report', compact('sales'));
    }

    public function clear()
    {
        \App\Models\Transaction::truncate();
        \App\Models\TransactionItem::truncate();

        return response()->json(['message' => 'All sales cleared successfully']);
    }
}