<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';
    protected $primaryKey = 'id_orders';

    protected $fillable = [
        'order_number',
        'is_pangandaran_area',
        'subtotal_amount',
        'shipping_cost',
        'total_amount',
        'kurir_latitude',
        'kurir_longitude',
        'users_id_users',
        'status_pesanan',
    ];

        public const OPERATIONAL_STATUSES = [
        'Produk Disiapkan',
        'produk_disiapkan',
        'Menunggu Kurir',
        'Sedang Dikirim',
        'Selesai',
    ];

    /**
     * Scope pesanan yang sudah selesai dikemas (PBI-05) dan siap ditugaskan ke kurir.
     */
    public function scopeReadyForCourier(Builder $query): Builder
    {
        return $query
            ->whereIn('status_pesanan', ['Produk Disiapkan', 'produk_disiapkan'])
            ->where(function (Builder $subQuery) {
                $subQuery->whereDoesntHave('shipment')
                    ->orWhereHas('shipment', fn (Builder $shipment) => $shipment->whereNull('kurir_detail_id'));
            });
    }

    /**
     * Scope daftar pesanan operasional PBI-06 beserta filter tab opsional.
     */
    public function scopeFilterOperational(Builder $query, ?string $tab = null): Builder
    {
        $query->whereIn('status_pesanan', self::OPERATIONAL_STATUSES);

        return match ($tab) {
            'ready' => $query->readyForCourier(),
            'assigned' => $query->where(function (Builder $subQuery) {
                $subQuery->whereIn('status_pesanan', ['Menunggu Kurir', 'Sedang Dikirim'])
                    ->orWhereHas('shipment', function (Builder $shipment) {
                        $shipment->where('status', 'picked_up')
                            ->orWhere(function (Builder $assigned) {
                                $assigned->where('status', 'assigned')
                                    ->whereNotNull('kurir_detail_id');
                            });
                    });
            }),
            'completed' => $query->where(function (Builder $subQuery) {
                $subQuery->where('status_pesanan', 'Selesai')
                    ->orWhereHas('shipment', fn (Builder $shipment) => $shipment->where('status', 'delivered'));
            }),
            default => $query,
        };
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_users', 'id_users');
    }

    public function pembeliDetail()
    {
        return $this->hasOne(PembeliDetail::class, 'users_id_users', 'users_id_users');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'orders_id_orders', 'id_orders');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'orders_id_orders', 'id_orders');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'orders_id_orders', 'id_orders');
    }

    public function shipment()
    {
        return $this->hasOne(Shipment::class, 'orders_id_orders', 'id_orders');
    }

    public function syncStatus(string $statusPesanan, string $status): void
    {
        $updates = [];

        if (Schema::hasColumn('orders', 'status_pesanan')) {
            $updates['status_pesanan'] = $statusPesanan;
        }

        if (Schema::hasColumn('orders', 'status')) {
            $updates['status'] = $status;
        }

        if (!empty($updates)) {
            DB::table('orders')
                ->where('id_orders', $this->id_orders)
                ->update($updates);
        }
    }
}