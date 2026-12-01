<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $userId = User::query()->value('id');

        $project = Project::firstOrCreate(
            ['name' => 'مشروع تجريبي'],
            ['description' => 'بيانات للتجربة', 'is_active' => true, 'created_by' => $userId]
        );

        $supplier = Supplier::firstOrCreate(
            ['name' => 'مورد الحديد'],
            ['phone' => '0910000000', 'created_by' => $userId]
        );

        $category = Category::firstOrCreate(
            ['name' => 'مواد بناء'],
            ['created_by' => $userId]
        );

        Item::firstOrCreate(
            ['name' => 'أسمنت', 'category_id' => $category->id],
            ['unit' => 'كيس', 'default_profit_percent' => 15, 'created_by' => $userId]
        );

        Item::firstOrCreate(
            ['name' => 'حديد 12'],
            ['category_id' => $category->id, 'unit' => 'طن', 'default_profit_percent' => 12, 'created_by' => $userId]
        );
    }
}
