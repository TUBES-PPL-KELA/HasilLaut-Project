<?php

namespace App\Services;

use App\DataTransferObjects\Coordinate;

class ShippingCostService
{
    public function hitungEstimasiOngkir(
        Coordinate $origin,
        Coordinate $destination,
        float $totalWeightKg = 0
    ): array {
        $distanceKm = $this->hitungJarakHaversine($origin, $destination);

        if ($distanceKm <= 15) {
            $tarifDasar = 10000;
            $biayaBerat = 0;
        } elseif ($distanceKm <= 50) {
            $tarifDasar = 15000 + (ceil($distanceKm - 15) * 1000);
            $biayaBerat = 0;
        } else {
            $tarifDasar = 25000 + (ceil($distanceKm - 50) * 1500);
            $biayaBerat = max(0, ceil($totalWeightKg - 2)) * 2000;
        }

        $totalCost = (int) ($tarifDasar + $biayaBerat);

        return [
            'distance_km' => round($distanceKm, 2),
            'weight_kg' => $totalWeightKg,
            'cost' => $totalCost,
        ];
    }

    public function hitungJarakHaversine(Coordinate $origin, Coordinate $destination): float
    {
        $earthRadius = 6371.0;

        $latFrom = deg2rad($origin->latitude);
        $lonFrom = deg2rad($origin->longitude);
        $latTo = deg2rad($destination->latitude);
        $lonTo = deg2rad($destination->longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) * sin($latDelta / 2)
            + cos($latFrom) * cos($latTo) * sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round($earthRadius * $c, 2);
    }
}