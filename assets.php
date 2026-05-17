<?php
/**
 * Centralized Asset Management for KFC App
 * Use this file to map item names to pictures. 
 * You can use full URLs or local paths (e.g., 'uploads/my_chicken.jpg')
 */

$KFC_ASSETS = [
    'app_logo' => 'https://upload.wikimedia.org/wikipedia/en/thumb/b/bf/KFC_logo.svg/1200px-KFC_logo.svg.png',
    'default_item' => 'https://images.unsplash.com/photo-1562967914-608f82629710?w=500',
    
    'categories' => [
        'Buckets' => [
            'icon' => '🍗',
            'banner' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=800'
        ],
        'Chicken Meals' => [
            'icon' => '🍱',
            'banner' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=800'
        ],
        'Burgers & Sandwiches' => [
            'icon' => '🍔',
            'banner' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?w=800'
        ],
        'Snacks' => [
            'icon' => '🍟',
            'banner' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=800'
        ],
        'Drinks' => [
            'icon' => '🥤',
            'banner' => 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=800'
        ],
        'Desserts' => [
            'icon' => '🍦',
            'banner' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=800'
        ]
    ],
    
    'menu_items' => [
        // Buckets
        '6-Pc Bucket' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
        '8-Pc Bucket' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
        '10-Pc Bucket' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?q=80&w=500',
        
        // Chicken Meals
        '1-pc Chicken Meal' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
        '1-Pc Chicken Combo' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
        '2-Pc Chicken Combo' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
        'Fully Loaded Meal' => 'https://images.unsplash.com/photo-1619096253460-72124505f037?q=80&w=500',
        'Chicken Steak Meal' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=500',
        
        // Burgers
        'Zinger Burger' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
        'Junior Zinger' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
        'Crispy Burger' => 'https://images.unsplash.com/photo-1521305916504-4a1121188589?q=80&w=500',
        
        // Snacks
        'Famous Bowl' => 'https://images.unsplash.com/photo-1606755962773-d324e0a13086?q=80&w=500',
        'Shawarma Twister' => 'https://images.unsplash.com/photo-1621800043295-a73fe2f76e2c?q=80&w=500',
        'Bucket of Fries' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?q=80&w=500',
        
        // Drinks
        'Iced Tea' => 'https://images.unsplash.com/photo-1499638673689-79a0b5115d87?q=80&w=500',
        'Coke Zero' => 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?q=80&w=500',
        'Real Mango Fizz' => 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?q=80&w=500',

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
