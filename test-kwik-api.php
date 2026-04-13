<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Webkul\NigeriaDelivery\Services\Courier\CourierInterface;

echo "=== KWIK API FINAL TEST ===\n\n";

$courier = app(CourierInterface::class);
echo "Courier: " . get_class($courier) . "\n\n";

$pickupAddress = [
    'address' => 'Broad St, Lagos Island, Lagos 102273, Lagos, Nigeria',
    'latitude' => 6.4524337,
    'longitude' => 3.3903842,
    'name' => 'Donraph Hair Store',
    'phone' => '+2347067730668',
];

$deliveryAddress = [
    'address' => 'Ikeja City Mall, Obafemi Awolowo Way, Ikeja, Lagos, Nigeria',
    'latitude' => 6.6018,
    'longitude' => 3.3515,
    'name' => 'John Doe',
    'phone' => '+2348012345678',
];

echo "Pickup: {$pickupAddress['address']}\n";
echo "Delivery: {$deliveryAddress['address']}\n\n";

$price = $courier->getEstimatedPrice($pickupAddress, $deliveryAddress);

echo "========================\n";
echo "Estimated Price: NGN " . number_format($price, 2) . "\n";
echo "========================\n\n";

if ($price > 0) {
    echo "✅ SUCCESS! Kwik API integration is working!\n";
} else {
    echo "❌ Price is 0. Something went wrong.\n";
}
