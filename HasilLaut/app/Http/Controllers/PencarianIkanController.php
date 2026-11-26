<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PencarianIkanController extends Controller
{
    /**
     * Mesin Utama Penyaring Data Pencarian Ikan (PBI-11).
     * Dapat digunakan melalui Dependency Injection oleh KatalogController atau dipanggil langsung.
     */
    public function index(Request $request, $query = null)
    {
        $validated = $request->validate([
            'q'        => ['nullable', 'string'],
            'search'   => ['nullable', 'string'],
            'category' => ['nullable', 'string'],
        ]);

        $keyword = Str::squish(trim($validated['search'] ?? $validated['q'] ?? ''));

        // 1. Jika query diberikan (dipanggil dari KatalogController via Dependency Injection)
        if ($query !== null) {
            $query->when($keyword !== '', function ($query) use ($keyword) {
                $tokens = array_values(array_filter(explode(' ', Str::lower($keyword))));

                $query->where(function ($subQuery) use ($tokens, $keyword) {
                    // Pencarian frasa penuh langsung (case-insensitive & aman SQL injection)
                    $like = '%' . Str::lower($keyword) . '%';
                    $subQuery->where(function ($q) use ($like) {
                        $q->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(hub_name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(description) LIKE ?', [$like])
                            ->orWhereHas('category', function ($cq) use ($like) {
                                $cq->whereRaw('LOWER(name) LIKE ?', [$like]);
                            });
                    });

                    // Pencarian multi-token spesifik (contoh: "Kakap Pangandaran" / "Udang Jepara")
                    if (count($tokens) > 1) {
                        $subQuery->orWhere(function ($multiTokenQuery) use ($tokens) {
                            foreach ($tokens as $token) {
                                $tokenLike = '%' . $token . '%';
                                $multiTokenQuery->where(function ($tokenCondition) use ($tokenLike) {
                                    $tokenCondition->whereRaw('LOWER(name) LIKE ?', [$tokenLike])
                                        ->orWhereRaw('LOWER(hub_name) LIKE ?', [$tokenLike])
                                        ->orWhereRaw('LOWER(description) LIKE ?', [$tokenLike])
                                        ->orWhereHas('category', function ($categoryQuery) use ($tokenLike) {
                                            $categoryQuery->whereRaw('LOWER(name) LIKE ?', [$tokenLike]);
                                        });
                                });
                            }
                        });
                    }
                });
            });

            return $keyword;
        }

        // 2. Jika dipanggil langsung via URL /pembeli/pencarian-ikan, alihkan ke katalog terpusat
        return redirect()->route('pembeli.katalog', array_filter([
            'search'   => $keyword,
            'category' => $validated['category'] ?? null,
        ]));
    }
}
