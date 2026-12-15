<?php
// Sample products – used when the database has no products
function getSampleProducts() {
    return [
        [
            'name' => 'Classic Leather Jacket',
            'price' => 129.99,
            'discount' => 15,
            'description' => 'Timeless leather jacket, perfect for any season. Made from genuine cowhide.',
            'image' => null,
            'shipping_price' => 0,
            'additional_images' => null,
            'category' => 'Fashion'
        ],
        [
            'name' => 'Wireless Earbuds Pro',
            'price' => 79.99,
            'discount' => 0,
            'description' => 'High-quality sound with active noise cancellation. 24h battery life.',
            'image' => null,
            'shipping_price' => 5.99,
            'additional_images' => null,
            'category' => 'Electronics'
        ],
        [
            'name' => 'Organic Green Tea Set',
            'price' => 24.99,
            'discount' => 10,
            'description' => 'Premium organic green tea leaves, hand-picked from the mountains.',
            'image' => null,
            'shipping_price' => 0,
            'additional_images' => null,
            'category' => 'Wellness'
        ],
        [
            'name' => 'Running Shoes Ultra',
            'price' => 149.99,
            'discount' => 20,
            'description' => 'Lightweight running shoes with responsive cushioning for maximum comfort.',
            'image' => null,
            'shipping_price' => 0,
            'additional_images' => null,
            'category' => 'Sports'
        ]
    ];
}