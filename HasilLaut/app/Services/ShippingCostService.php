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
        $distanceKm = $this->calculateDistanceKm($origin, $destination);
        $baseCost = 15000;
        $extraWeightCost = $totalWeightKg > 1 ? (int) ceil($totalWeightKg - 1) * 5000 : 0;
        $distanceCost = $distanceKm > 5 ? (int) ceil($distanceKm - 5) * 2000 : 0;
        $totalCost = $baseCost + $extraWeightCost + $distanceCost;

        return [
            'distance_km' => round($distanceKm, 2),
            'weight_kg' => $totalWeightKg,
            'cost' => $totalCost,
        ];
    }

    private function calculateDistanceKm(Coordinate $origin, Coordinate $destination): float
    {
        $earthRadius = 6371.0;

        $latFrom = deg2rad((float) ($origin->latitude ?? $origin->lat ?? 0));
        $lonFrom = deg2rad((float) ($origin->longitude ?? $origin->lng ?? $origin->lon ?? 0));
        $latTo = deg2rad((float) ($destination->latitude ?? $destination->lat ?? 0));
        $lonTo = deg2rad((float) ($destination->longitude ?? $destination->lng ?? $destination->lon ?? 0));

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $angle * $earthRadius;
    }
}