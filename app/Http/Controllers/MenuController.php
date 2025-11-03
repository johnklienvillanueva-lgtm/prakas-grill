<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;

class MenuController extends Controller
{
    public function fetch()
    {
        $menuItems = Menu::all();
        return response()->json($menuItems);
    }
}
