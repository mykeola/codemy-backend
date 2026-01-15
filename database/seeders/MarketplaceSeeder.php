<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Marketplace\Models\Product;

class MarketplaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Product 1: An Ebook
        Product::create([
            'title' => 'The Modular Monolith Guide',
            'description' => 'A comprehensive guide to building scalable Laravel applications.',
            'price' => 4500.00, // ₦4,500
            'file_url' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf', // Dummy PDF
            'thumbnail_url' => 'https://placehold.co/600x400/252f3f/ffffff?text=Laravel+Guide',
            'is_active' => true,
        ]);

        // Product 2: A Video Course Supplement
        Product::create([
            'title' => 'React & Laravel Cheatsheet',
            'description' => 'Quick reference cards for fullstack development.',
            'price' => 1500.00, // ₦1,500
            'file_url' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
            'thumbnail_url' => 'https://placehold.co/600x400/e3342f/ffffff?text=React+Cheatsheet',
            'is_active' => true,
        ]);

        // Product 3: A Premium Template
        Product::create([
            'title' => 'E-Commerce UI Kit',
            'description' => 'Ready-to-use Figma templates for your next project.',
            'price' => 8000.00, // ₦8,000
            'file_url' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
            'thumbnail_url' => 'https://placehold.co/600x400/38c172/ffffff?text=UI+Kit',
            'is_active' => true,
        ]);
    }
}