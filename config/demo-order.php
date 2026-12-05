<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Order
    |--------------------------------------------------------------------------
    |
    | Keranjang contoh untuk halaman cart, checkout, dan status selama alur
    | order belum tersambung ke database. Item merujuk ke slug di config/menu.
    |
    */

    'table' => 'Meja 05',
    'code' => 'RST-0524',

    'items' => [
        [
            'slug' => 'spaghetti-carbonara',
            'qty' => 2,
            'note' => 'Tanpa lada hitam',
        ],
        [
            'slug' => 'pizza-margherita',
            'qty' => 1,
            'note' => null,
        ],
        [
            'slug' => 'tiramisu',
            'qty' => 1,
            'note' => null,
        ],
    ],

];
