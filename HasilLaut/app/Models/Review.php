<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $table = 'reviews';
    protected $primaryKey = 'id_reviews';

    protected $fillable = [
        'rating',
        'comment',
        'orders_id_orders',
        'users_id_users',
        'product_id_product',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_users', 'id_users');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'orders_id_orders', 'id_orders');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id_product', 'id_product');
    }
}
