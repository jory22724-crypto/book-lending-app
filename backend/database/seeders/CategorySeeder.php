<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['روايات', 'Novels'],
            ['علوم', 'Science'],
            ['تاريخ', 'History'],
            ['برمجة', 'Programming'],
            ['أطفال', 'Children'],
        ];
        foreach ($items as [$ar, $en]) {
            Category::firstOrCreate(['name_en' => $en], ['name_ar' => $ar]);
        }
    }
}