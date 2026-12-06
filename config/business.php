<?php
/**
 * Business details shown on invoices, reports and the app header.
 * Change them here and every print page picks them up.
 */
return [
    'name'      => 'Greenfields Agro Services',
    'short'     => 'Greenfields Agro',
    'tagline'   => 'Pesticides, Fertilizers & Seeds',
    'address'   => 'MEO Chowk Sankhtra Road, Dhamthal',
    'phone'     => '+923036024518',
    'logo'      => 'images/logo.jpg',      // full-size, for A4 prints
    'logo_sm'   => 'images/logo_sm.png',   // small, for screen and thermal prints
    'favicon'   => 'images/favicon.png',
    'thanks_ur' => 'آپ کا بھروسہ ہمیشہ',
    'thanks_en' => 'Thank you for your business.',

    // Shown in the "Payment details" box of the A4 invoice
    'payment' => [
        'bank'     => 'HBL',
        'title'    => 'Muhammad Khizar',
        'account'  => '23647001156403',
        'iban'     => 'PK59HABB0023647001156403',
        'branch'   => 'Damthal Branch',
        'qr'       => 'images/payment_qr.jpg',
    ],
];
