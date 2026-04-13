<?php

return [
    'cashondelivery'  => [
        'code'        => 'cashondelivery',
        'title'       => 'Cash On Delivery',
        'description' => 'Cash On Delivery',
        'class'       => 'Webkul\Payment\Payment\CashOnDelivery',
        'active'      => true,
        'sort'        => 1,
    ],

    'moneytransfer'   => [
        'code'        => 'moneytransfer',
        'title'       => 'Money Transfer',
        'description' => 'Money Transfer',
        'class'       => 'Webkul\Payment\Payment\MoneyTransfer',
        'active'      => true,
        'sort'        => 2,
    ],

    'flutterwave' => [
        'code'        => 'flutterwave',
        'title'       => 'Flutterwave',
        'description' => 'Pay with Card, Bank Transfer, USSD, or Mobile Money',
        'class'       => 'Webkul\Payment\Payment\Flutterwave',
        'active'      => true,
        'sort'        => 3,
    ],
];
