<?php
/**
 * Centralized Asset Management for KFC App
 * Use this file to map item names to pictures. 
 * You can use full URLs or local paths (e.g., 'uploads/my_chicken.jpg')
 */

$KFC_ASSETS = [
    'app_logo' => 'pics/logo.png',
    'default_item' => 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500',
    
    'categories' => [
        'Buckets' => [
            'icon' => '🍗',
            'banner' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=800'
        ],
        'Chicken Meals' => [
            'icon' => '🍱',
            'banner' => 'https://images.unsplash.com/photo-1626082866735-a7458145248a?w=800'
        ],
        'Burgers & Sandwiches' => [
            'icon' => '🍔',
            'banner' => 'https://images.unsplash.com/photo-1594212699903-ec8a3eca50f5?w=800'
        ],
        'Snacks' => [
            'icon' => '🍟',
            'banner' => 'https://images.unsplash.com/photo-1518013391915-e436f57eb1b7?w=800'
        ],
        'Drinks' => [
            'icon' => '🥤',
            'banner' => 'https://images.unsplash.com/photo-1581006852262-e4307cf6283a?w=800'
        ],
        'Desserts' => [
            'icon' => '🍦',
            'banner' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=800'
        ]
    ],
    
    'menu_items' => [
        // Buckets
        '6-Pc Bucket' => 'pics/6pcs bucket.jpg',
        '8-Pc Bucket' => 'pics/8pcs bucket.jpg',
        '10-Pc Bucket' => 'pics/10pcs.jpg',
        
        // Chicken Meals
        '1-pc Chicken Meal' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1',
        '1-Pc Chicken Combo' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c0',
        '2-Pc Chicken Combo' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1',
        'Fully Loaded Meal' => 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800',
        'Chicken Steak Meal' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c2',
        
        // Burgers
        'Zinger Burger' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0',
        'Junior Zinger' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d1',
        'Crispy Burger' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d2',
        
        // Snacks
        'Famous Bowl' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0',
        'Shawarma Twister' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e1',
        'Bucket of Fries' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e2',
        
        // Drinks
        'Iced Tea' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f0',
        'Coke Zero' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f1',
        'Real Mango Fizz' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f2',

        // Desserts
        'Chocolate Sundae' => 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800',
        'Brownie' => 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7801',
        'Egg Tart' => 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7802',
    ],

    'customization_rules' => [
        'chicken' => [
            'options' => ['Original Recipe', 'Hot & Crispy'],
            'required' => true
        ],
        'sides' => [
            'options' => ['Mashed Potato', 'Buttered Corn', 'Crispy Fries', 'Coleslaw', 'Mushroom Soup'],
            'limit' => 1
        ],
        'drinks' => [
            'options' => ['Coke', 'Sprite', 'Iced Tea', 'Mango Fizz', 'Water'],
            'limit' => 1
        ]
    ]
];

function getKFCImage($name, $db_image = null) {
    global $KFC_ASSETS;
    
    // 1. Precise Match
    if (isset($KFC_ASSETS['menu_items'][$name])) {
        return $KFC_ASSETS['menu_items'][$name];
    }

    // 2. Case-insensitive or slight variation match
    foreach ($KFC_ASSETS['menu_items'] as $asset_name => $path) {
        if (strcasecmp(trim($asset_name), trim($name)) === 0) {
            // Encode spaces for local files to ensure browser can find them
            if (strpos($path, 'pics/') === 0) {
                 return str_replace(' ', '%20', $path);
            }
            return $path;
        }
    }
    
    // 3. Fallback to database image if provided
    if (!empty($db_image) && (strpos($db_image, 'http') === 0 || strpos($db_image, 'pics/') === 0)) {
         if (strpos($db_image, 'pics/') === 0) {
              return str_replace(' ', '%20', $db_image);
         }
         return $db_image;
    }
    
    // 4. Final fallback
    return $KFC_ASSETS['default_item'] ?? 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500';
}
