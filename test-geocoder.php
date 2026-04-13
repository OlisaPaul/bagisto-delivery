<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Webkul\NigeriaDelivery\Helpers\Geocoder;

echo "=== GEOCODER TEST ===\n\n";

$testCities = [
    ['city' => 'Ojo', 'state' => 'Lagos'],
    ['city' => 'Ikeja', 'state' => 'Lagos'],
    ['city' => 'Victoria Island', 'state' => 'Lagos'],
    ['city' => 'Lekki', 'state' => 'Lagos'],
];

foreach ($testCities as $location) {
    $coords = Geocoder::getCoordinates($location['city'], $location['state']);
    echo "{$location['city']}, {$location['state']}: ";
    echo "Lat: {$coords['latitude']}, Lng: {$coords['longitude']}\n";
}

echo "\n=== Test Complete ===\n";
