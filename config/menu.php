<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Menu Categories
    |--------------------------------------------------------------------------
    |
    | Konsep: trattoria Italia modern, mid-range. Kategori mengikuti urutan
    | sajian khas Italia: antipasti → pasta → pizza → secondi → dolci.
    |
    */

    'categories' => [
        'antipasti' => [
            'label' => 'Antipasti',
            'tagline' => 'Untuk dibagi',
            'icon' => 'fa-bread-slice',
        ],
        'pasta' => [
            'label' => 'Pasta',
            'tagline' => 'Buatan rumah',
            'icon' => 'fa-utensils',
        ],
        'pizza' => [
            'label' => 'Pizza',
            'tagline' => 'Dari oven',
            'icon' => 'fa-pizza-slice',
        ],
        'secondi' => [
            'label' => 'Secondi',
            'tagline' => 'Piring utama',
            'icon' => 'fa-drumstick-bite',
        ],
        'dolci' => [
            'label' => 'Dolci',
            'tagline' => 'Penutup',
            'icon' => 'fa-ice-cream',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Harga dalam rupiah penuh (integer). `featured` dipakai halaman home.
    | Ganti sumber ini dengan query database saat menu menjadi dinamis.
    |
    */

    'items' => [
        [
            'slug' => 'bruschetta-pomodoro',
            'name' => 'Bruschetta Pomodoro',
            'price' => 45000,
            'category' => 'antipasti',
            'image' => 'bruschetta.webp',
            'featured' => true,
            'description' => 'Roti panggang, tomat segar, basil, dan minyak zaitun.',
            'detail' => 'Empat potong roti sourdough yang dipanggang di oven batu, lalu ditaburi tomat cherry, basil segar, bawang putih, dan minyak zaitun extra virgin. Cocok untuk dibagi sebelum hidangan utama.',
        ],
        [
            'slug' => 'insalata-caprese',
            'name' => 'Insalata Caprese',
            'price' => 55000,
            'category' => 'antipasti',
            'image' => 'caprese.webp',
            'featured' => false,
            'description' => 'Mozzarella, tomat, basil, dan balsamic glaze.',
            'detail' => 'Mozzarella fior di latte, tomat matang, dan basil segar dengan siraman balsamic glaze serta minyak zaitun. Ringan, segar, dan paling pas sebagai pembuka.',
        ],
        [
            'slug' => 'ali-di-pollo',
            'name' => 'Ali di Pollo',
            'price' => 55000,
            'category' => 'antipasti',
            'image' => 'menu-1.webp',
            'featured' => false,
            'description' => 'Sayap ayam panggang dengan saus lemon dan rosemary.',
            'detail' => 'Sayap ayam yang dimarinasi lemon, bawang putih, dan rosemary, lalu dipanggang hingga kulitnya renyah. Disajikan dengan saus yogurt dan potongan sayuran segar.',
        ],
        [
            'slug' => 'spaghetti-carbonara',
            'name' => 'Spaghetti Carbonara',
            'price' => 85000,
            'category' => 'pasta',
            'image' => 'pasta-carbonara.webp',
            'featured' => true,
            'description' => 'Telur, pecorino, pancetta, dan lada hitam.',
            'detail' => 'Spaghetti al dente dengan saus telur dan pecorino romano, pancetta panggang, serta lada hitam yang baru digiling. Tanpa krim — resep klasik Roma.',
        ],
        [
            'slug' => 'penne-arrabbiata',
            'name' => 'Penne all\'Arrabbiata',
            'price' => 75000,
            'category' => 'pasta',
            'image' => 'pasta-arrabbiata.webp',
            'featured' => false,
            'description' => 'Saus tomat pedas dengan bawang putih dan cabai.',
            'detail' => 'Penne rigate dengan saus tomat San Marzano, bawang putih, cabai merah, dan minyak zaitun. Pedasnya hangat, bukan menyengat, dengan taburan parmigiano.',
        ],
        [
            'slug' => 'pizza-margherita',
            'name' => 'Pizza Margherita',
            'price' => 85000,
            'category' => 'pizza',
            'image' => 'pizza-margherita.webp',
            'featured' => true,
            'description' => 'Tomat, mozzarella, basil, dan minyak zaitun.',
            'detail' => 'Adonan fermentasi 48 jam, dipanggang di oven batu hingga pinggirnya menggelembung. Ditaburi saus tomat, mozzarella, basil segar, dan minyak zaitun setelah keluar dari oven.',
        ],
        [
            'slug' => 'pizza-diavola',
            'name' => 'Pizza Diavola',
            'price' => 95000,
            'category' => 'pizza',
            'image' => 'pizza-diavola.webp',
            'featured' => false,
            'description' => 'Salami pedas, mozzarella, dan cabai.',
            'detail' => 'Pizza dengan salami piccante, mozzarella, saus tomat, dan irisan cabai merah. Untuk yang suka rasa kuat dan sedikit pedas.',
        ],
        [
            'slug' => 'tagliata-di-manzo',
            'name' => 'Tagliata di Manzo',
            'price' => 145000,
            'category' => 'secondi',
            'image' => 'tagliata.webp',
            'featured' => true,
            'description' => 'Sirloin panggang, rosemary, dan kentang.',
            'detail' => 'Sirloin yang dipanggang medium, diiris tipis, lalu disiram mentega rosemary. Disajikan dengan kentang panggang dan rocket salad.',
        ],
        [
            'slug' => 'pollo-alla-cacciatora',
            'name' => 'Pollo alla Cacciatora',
            'price' => 90000,
            'category' => 'secondi',
            'image' => 'pollo-cacciatora.webp',
            'featured' => false,
            'description' => 'Ayam dengan tomat, zaitun, dan basil.',
            'detail' => 'Ayam yang dimasak perlahan dengan tomat San Marzano, zaitun, bawang putih, dan basil. Disajikan dengan kentang panggang.',
        ],
        [
            'slug' => 'gamberi-alla-griglia',
            'name' => 'Gamberi alla Griglia',
            'price' => 110000,
            'category' => 'secondi',
            'image' => 'gamberi.webp',
            'featured' => false,
            'description' => 'Udang panggang, lemon, dan herbs.',
            'detail' => 'Udang besar yang dipanggang dengan mentega lemon, bawang putih, dan parsley. Disajikan dengan salad rocket dan irisan lemon.',
        ],
        [
            'slug' => 'tiramisu',
            'name' => 'Tiramisu',
            'price' => 45000,
            'category' => 'dolci',
            'image' => 'tiramisu.webp',
            'featured' => false,
            'description' => 'Mascarpone, kopi, dan kakao.',
            'detail' => 'Lapisan savoiardi yang direndam espresso, krim mascarpone, dan taburan kakao. Dibuat setiap pagi dan disajikan dingin.',
        ],
    ],

];
