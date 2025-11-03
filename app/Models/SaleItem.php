<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = ['sale_id', 'menu_id', 'quantity','price'];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}
