<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electronics',
                'description' => 'Gadgets, audio and smart devices for everyday life.',
                'image' => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'Fashion',
                'description' => 'Clothing, shoes and accessories for every style.',
                'image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'Home & Kitchen',
                'description' => 'Cookware, lighting and essentials for your home.',
                'image' => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'Beauty',
                'description' => 'Skincare, makeup and fragrances you will love.',
                'image' => 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'name' => 'Sports & Fitness',
                'description' => 'Equipment and gear to keep you active.',
                'image' => 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($categories as $data) {
            $category = Category::firstOrNew([
                'name' => $data['name']
            ]);

            $category->description = $data['description'];
            $category->image = $data['image'];
            $category->save();
        }
    }
}
