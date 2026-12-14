<?php

namespace App\DataTransferObjects;

use InvalidArgumentException;

readonly class Coordinate
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
        if ($latitude < -90.0 || $latitude > 90.0) {
            throw new InvalidArgumentException("Latitude tidak valid: {$latitude}");
        }

        if ($longitude < -180.0 || $longitude > 180.0) {
            throw new InvalidArgumentException("Longitude tidak valid: {$longitude}");
        }
    }

    public static function fromLatLng(float|string $latitude, float|string $longitude): self
    {
        return new self((float) $latitude, (float) $longitude);
    }
}