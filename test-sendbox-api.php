<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Webkul\NigeriaDelivery\Services\Courier\CourierInterface;

echo "=== SEND BOX API TEST ===\n";

$courier = app(CourierInterface::class);
echo "Working with courier: " . get_class($courier) . "\n";

if (!($courier instanceof \Webkul\NigeriaDelivery\Services\Courier\SendboxCourier)) {
    echo "ERROR: Current courier is NOT Sendbox. Please check your .env or Admin settings.\n";
    exit(1);
}

$pickup = [
    'address' => '123 Store Street',
    'city'    => 'Lagos',
    'state'   => 'Lagos',
    'country' => 'NG',
];

$delivery = [
    'address' => '456 Customer Ave',
    'city'    => 'Lagos',
    'state'   => 'Lagos',
    'country' => 'NG',
];

echo "\nTesting Quote API...\n";
try {
    $price = $courier->getEstimatedPrice($pickup, $delivery);
    echo "Estimated Price: NGN " . $price . "\n";
    
    if ($price > 0) {
        echo "✅ Quote API is working!\n";
    } else {
        echo "⚠️  Quote API returned 0. This might be due to incorrect credentials or an invalid address.\n";
    }
} catch (\Exception $e) {
    echo "❌ Quote API Failed: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
