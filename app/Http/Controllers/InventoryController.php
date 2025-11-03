<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;

class InventoryController extends Controller
{
    public function index()
    {
        $activePage = 'inventory';
        $menus = Menu::all(); // ✅ Fetch all menu items from DB
        return view('inventory', compact('activePage', 'menus'));
    }
}
