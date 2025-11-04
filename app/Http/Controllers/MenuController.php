<?php

namespace App\Http\Controllers;

use App\Models\Menu;

class MenuController extends Controller
{
    public function fetch()
    {
        // return minimal fields for POS
        return response()->json(
            Menu::select('id','name','price','stock')->orderBy('name')->get()
        );
    }
}
