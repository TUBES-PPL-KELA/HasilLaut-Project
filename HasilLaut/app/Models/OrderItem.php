<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';
    protected $primaryKey = 'id_order_items';

    protected $fillable = [
        'orders_id_orders',
        'product_id_product',
        'flash_sale_item_id',
        'quantity',
        'price',
        'subtotal',
    ];

    /**
     * Relasi ke tabel orders
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'orders_id_orders', 'id_orders');
    }

    /**
     * Relasi ke tabel products
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id_product', 'id_product');
    }

    /**
     * Relasi ke tabel flash_sale_items
     */
    public function flashSaleItem()
    {
        return $this->belongsTo(FlashSaleItem::class, 'flash_sale_item_id', 'id_flash_sale_item'); // Sesuaikan PK jika berbeda
    }
}