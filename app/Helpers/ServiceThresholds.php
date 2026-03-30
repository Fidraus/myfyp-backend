<?php

namespace App\Helpers;

/**
 * Service threshold lookup — mirrors kServiceThresholds in Dart.
 * Returns ['months' => int|null, 'mileage_km' => float|null]
 */
class ServiceThresholds
{
    private static array $map = [
        // Car
        'Oil Change'                  => ['months' => 3,  'mileage_km' => 5000],
        'Tyre Replacement'            => ['months' => 24, 'mileage_km' => 40000],
        'Brake Service'               => ['months' => 12, 'mileage_km' => 20000],
        'Engine Tune-Up'              => ['months' => 6,  'mileage_km' => 10000],
        'Air Filter'                  => ['months' => 12, 'mileage_km' => 15000],
        'Battery Replacement'         => ['months' => 24, 'mileage_km' => 60000],
        'Transmission Service'        => ['months' => 24, 'mileage_km' => 50000],
        'Coolant Flush'               => ['months' => 24, 'mileage_km' => 40000],
        'AC Service'                  => ['months' => 12, 'mileage_km' => null],
        'Full Inspection'             => ['months' => 6,  'mileage_km' => 10000],
        // Motorcycle
        'Engine Oil'                  => ['months' => 3,  'mileage_km' => 3000],
        'Chain Lube'                  => ['months' => 1,  'mileage_km' => 500],
        'Chain Change'                => ['months' => 12, 'mileage_km' => 15000],
        'Brake Pad'                   => ['months' => 12, 'mileage_km' => 20000],
        'Spark Plug'                  => ['months' => 24, 'mileage_km' => 20000],
        'Drive Belt'                  => ['months' => 24, 'mileage_km' => 25000],
        'Carburetor / Throttle Body'  => ['months' => 12, 'mileage_km' => 15000],
    ];

    public static function get(string $serviceType): array
    {
        return self::$map[$serviceType] ?? ['months' => null, 'mileage_km' => null];
    }

    public static function hasThreshold(string $serviceType): bool
    {
        return array_key_exists($serviceType, self::$map);
    }
}
