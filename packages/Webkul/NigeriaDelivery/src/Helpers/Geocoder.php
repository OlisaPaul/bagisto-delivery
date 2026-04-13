<?php

namespace Webkul\NigeriaDelivery\Helpers;

class Geocoder
{
    /**
     * Nigerian cities and their approximate coordinates
     */
    protected static $nigerianCities = [
        // Lagos State
        'lagos' => ['lat' => 6.5244, 'lng' => 3.3792],
        'lagos island' => ['lat' => 6.4524, 'lng' => 3.3903],
        'ikeja' => ['lat' => 6.6018, 'lng' => 3.3515],
        'surulere' => ['lat' => 6.4969, 'lng' => 3.3582],
        'yaba' => ['lat' => 6.5155, 'lng' => 3.3711],
        'victoria island' => ['lat' => 6.4281, 'lng' => 3.4219],
        'lekki' => ['lat' => 6.4474, 'lng' => 3.4739],
        'ikoyi' => ['lat' => 6.4541, 'lng' => 3.4316],
        'ajah' => ['lat' => 6.4667, 'lng' => 3.5667],
        'ojo' => ['lat' => 6.4583, 'lng' => 3.1583],
        'badagry' => ['lat' => 6.4167, 'lng' => 2.8833],
        'epe' => ['lat' => 6.5833, 'lng' => 3.9833],
        'ikorodu' => ['lat' => 6.6194, 'lng' => 3.5106],
        'agege' => ['lat' => 6.6167, 'lng' => 3.3167],
        'mushin' => ['lat' => 6.5333, 'lng' => 3.3500],
        'apapa' => ['lat' => 6.4500, 'lng' => 3.3667],
        
        // Abuja
        'abuja' => ['lat' => 9.0765, 'lng' => 7.3986],
        'garki' => ['lat' => 9.0333, 'lng' => 7.4833],
        'wuse' => ['lat' => 9.0667, 'lng' => 7.4833],
        'maitama' => ['lat' => 9.0833, 'lng' => 7.5000],
        
        // Other major cities
        'kano' => ['lat' => 12.0022, 'lng' => 8.5920],
        'ibadan' => ['lat' => 7.3775, 'lng' => 3.9470],
        'port harcourt' => ['lat' => 4.8156, 'lng' => 7.0498],
        'benin city' => ['lat' => 6.3350, 'lng' => 5.6037],
        'kaduna' => ['lat' => 10.5105, 'lng' => 7.4165],
        'enugu' => ['lat' => 6.5244, 'lng' => 7.5106],
        'jos' => ['lat' => 9.8965, 'lng' => 8.8583],
        'ilorin' => ['lat' => 8.4966, 'lng' => 4.5426],
        'onitsha' => ['lat' => 6.1667, 'lng' => 6.7833],
        'aba' => ['lat' => 5.1167, 'lng' => 7.3667],
        'abeokuta' => ['lat' => 7.1475, 'lng' => 3.3619],
        'warri' => ['lat' => 5.5167, 'lng' => 5.7500],
        'calabar' => ['lat' => 4.9517, 'lng' => 8.3417],
        'uyo' => ['lat' => 5.0500, 'lng' => 7.9333],
        'akure' => ['lat' => 7.2571, 'lng' => 5.2058],
        'owerri' => ['lat' => 5.4840, 'lng' => 7.0351],
        'minna' => ['lat' => 9.6139, 'lng' => 6.5569],
        'sokoto' => ['lat' => 13.0622, 'lng' => 5.2339],
        'bauchi' => ['lat' => 10.3158, 'lng' => 9.8442],
        'maiduguri' => ['lat' => 11.8333, 'lng' => 13.1500],
    ];

    /**
     * Get coordinates for a Nigerian city
     *
     * @param string $city
     * @param string $state
     * @return array ['latitude' => float, 'longitude' => float]
     */
    public static function getCoordinates(string $city, string $state = ''): array
    {
        $cityKey = strtolower(trim($city));
        
        // Try exact match first
        if (isset(self::$nigerianCities[$cityKey])) {
            return [
                'latitude' => self::$nigerianCities[$cityKey]['lat'],
                'longitude' => self::$nigerianCities[$cityKey]['lng'],
            ];
        }
        
        // Try partial match
        foreach (self::$nigerianCities as $knownCity => $coords) {
            if (str_contains($cityKey, $knownCity) || str_contains($knownCity, $cityKey)) {
                return [
                    'latitude' => $coords['lat'],
                    'longitude' => $coords['lng'],
                ];
            }
        }
        
        // Default to Lagos if city not found
        return [
            'latitude' => 6.5244,
            'longitude' => 3.3792,
        ];
    }
}
