<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;

class ReportController extends Controller
{
    public function index()
    {
        $sales = Sale::with(['items.menu'])->orderBy('created_at', 'desc')->get();
        return view('report', compact('sales'));
    }
}