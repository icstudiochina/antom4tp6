<?php
return [
    'gateway_url' => env('antom.gateway_url', 'https://open-sea-global.alipay.com'),

    'client_id'            => env('antom.client_id', ''),
    'merchant_private_key' => env('antom.merchant_private_key', ''),
    'antom_public_key'     => env('antom.ant_public_key', ''),

    'currency'             => 'HKD',
    'default_description'  => 'Service Fee',
    'payment_notify_url'   => env('antom.payment_notify_url', ''),
    'payment_redirect_url' => env('antom.payment_redirect_url', ''),

    'payment_methods' => ['ALIPAY_HK', 'OCTOPUS', 'PAYME', 'CREDIT_CARD', 'UNIONPAY'],
];
