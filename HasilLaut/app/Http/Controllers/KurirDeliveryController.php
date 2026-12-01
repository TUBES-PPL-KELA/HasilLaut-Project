<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Order;
use App\Models\PembeliDetail;

class KurirDeliveryController extends Controller
{
    /**
     * PBI-19: Menampilkan Detail Tujuan, Rincian Pesanan & Peta Navigasi Kurir.
     */
    public function show($id)
    {
        $order = Order::with(['user', 'payment', 'orderItems.product'])->findOrFail($id);

        // Ambil alamat lengkap, nomor telepon, dan koordinat GPS pembeli
        $pembeliDetail = PembeliDetail::where('users_id_users', $order->users_id_users)->first();

        // Koordinat titik asal: HasilLaut Hub Pangandaran
        $hubLocation = [
            'name' => 'HasilLaut Hub Pangandaran',
            'lat'  => -7.667500,
            'lng'  => 108.647500,
        ];

        // Koordinat tujuan pembeli (fallback ke area Pangandaran jika belum diset)
        $destLat = (float) ($pembeliDetail->latitude ?? -7.685134);
        $destLng = (float) ($pembeliDetail->longitude ?? 108.654099);

        // Format nomor HP penerima ke standar WhatsApp (628xxx)
        $rawPhone = $pembeliDetail->phone_number ?? '081234567890';
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
        if (str_starts_with($cleanPhone, '0')) {
            $waPhone = '62' . substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '62')) {
            $waPhone = $cleanPhone;
        } else {
            $waPhone = '62' . $cleanPhone;
        }

        // URL Pintasan Integrasi Google Maps menuju lokasi pembeli
        $googleMapsUrl = "https://www.google.com/maps/dir/?api=1&origin={$hubLocation['lat']},{$hubLocation['lng']}&destination={$destLat},{$destLng}&travelmode=driving";

        return view('kurir.detail-tugas', compact(
            'order',
            'pembeliDetail',
            'hubLocation',
            'destLat',
            'destLng',
            'waPhone',
            'googleMapsUrl'
        ));
    }

    /**
     * Memperbarui status pengiriman kurir & unggah foto bukti terima (PoD).
     */
    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $request->validate([
            'action_status' => 'required|in:dikirim,sampai',
            'pod_photo'     => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('pod_photo')) {
            $path = $request->file('pod_photo')->store('pod_photos', 'public');
            if (Schema::hasColumn('orders', 'delivery_proof')) {
                $order->delivery_proof = $path;
            }
        }

        if (Schema::hasColumn('orders', 'delivery_status')) {
            $order->delivery_status = $request->action_status === 'dikirim'
                ? 'Dalam Perjalanan ke Lokasi'
                : 'Pesanan Sudah Sampai';
        }

        $order->save();

        $pesan = $request->action_status === 'dikirim'
            ? 'Status diperbarui: Pesanan sedang dikirim menuju lokasi pembeli.'
            : 'Status diperbarui: Pesanan telah sampai dan diserahkan ke pembeli.';

        return redirect()->route('kurir.tugas.show', $order->id_orders)->with('success', $pesan);
    }
}