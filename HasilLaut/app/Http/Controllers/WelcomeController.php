<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(): View
    {
        $topTrendProducts = Product::query()
            ->where('is_top_tren', true)
            ->whereHas('inventoryBatches', fn ($query) => $query->where('stock', '>', 0))
            ->withSum(
                ['inventoryBatches as available_stock' => fn ($query) => $query->where('stock', '>', 0)],
                'stock'
            )
            ->latest('id_product')
            ->limit(6)
            ->get();

        // Data statistik dinamis terhubung ke DB (real-time, aman & anggun meski data DB kosong)
        $totalStokKg = (float) (InventoryBatch::where('stock', '>', 0)->sum('stock') ?? 0);
        $totalProduk = Product::count();
        $totalNelayan = User::where('role', 'nelayan')->count();
        if ($totalNelayan === 0) {
            $totalNelayan = User::count();
        }
        $totalKategori = Category::count();

        $stats = [
            'total_stok_kg' => $totalStokKg,
            'total_produk' => $totalProduk,
            'total_nelayan' => $totalNelayan,
            'total_kategori' => $totalKategori,
        ];

        return view('welcome', compact('topTrendProducts', 'stats'));
    }
}
