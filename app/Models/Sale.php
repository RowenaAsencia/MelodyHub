<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = ['transaction_number', 'customer_id', 'customer_name', 'user_id', 'subtotal', 'discount', 'total', 'payment_method', 'amount_paid', 'change_amount', 'payment_status', 'sold_at'];

    protected $casts = ['sold_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
}
