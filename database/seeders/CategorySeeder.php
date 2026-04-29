<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Еда', 'emoji' => '🍔'],
            ['name' => 'Транспорт', 'emoji' => '🚗'],
            ['name' => 'Кафе', 'emoji' => '☕'],
            ['name' => 'Супермаркет', 'emoji' => '🛒'],
            ['name' => 'Доход', 'emoji' => '💰'],
            ['name' => 'Прочее', 'emoji' => '📌'],
            ['name' => 'Развлечения', 'emoji' => '🎬'],
            ['name' => 'Здоровье', 'emoji' => '💊'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
