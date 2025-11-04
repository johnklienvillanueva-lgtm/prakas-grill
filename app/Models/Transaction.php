<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
    'subtotal',
    'vat',
    'discount',
    'total_amount',
    'cash_tendered',
    'change_due',
    'payment_type',
];


    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }
}