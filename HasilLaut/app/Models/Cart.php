<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $table = 'carts';
    protected $primaryKey = 'id_carts'; // Sesuai ERD
    protected $fillable = ['users_id_users'];

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_users', 'id_users');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'carts_id_carts', 'id_carts');
    }

    public function calculateSubtotal(): float|int
    {
        $subtotal = 0;

        foreach ($this->cartItems as $item) {
            if ($item->product) {
                $subtotal += ($item->quantity * $item->effective_price);
            }
        }

        return $subtotal;
    }
}