<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Validation\Rule;

class ProductController extends CrudController
{
    protected function model(): string { return Product::class; }
    protected function prefix(): string { return 'products'; }
    protected function title(): string { return 'สินค้า'; }
    protected function searchable(): array { return ['name', 'detail']; }
    protected function with(): array { return ['category']; }

    protected function columns(): array
    {
        return [
            ['key' => 'id', 'label' => '#'],
            ['key' => 'image', 'label' => 'รูป', 'type' => 'image'],
            ['key' => 'name', 'label' => 'ชื่อสินค้า'],
            ['key' => 'category.name', 'label' => 'ประเภท'],
            ['key' => 'price', 'label' => 'ราคา', 'type' => 'money'],
            ['key' => 'unit', 'label' => 'หน่วย'],
            ['key' => 'views', 'label' => 'เข้าชม'],
        ];
    }

    protected function fields(?int $id = null): array
    {
        return [
            'category_id' => ['label' => 'ประเภทสินค้า', 'type' => 'select',
                'options' => Category::orderBy('name')->pluck('name', 'id')->all(),
                'rules' => ['nullable', Rule::exists('categories', 'id')]],
            'name' => ['label' => 'ชื่อสินค้า', 'type' => 'text', 'rules' => ['required', 'min:3', 'max:200']],
            'detail' => ['label' => 'รายละเอียด', 'type' => 'textarea', 'rules' => ['nullable', 'max:5000']],
            'price' => ['label' => 'ราคา', 'type' => 'number', 'step' => '0.01',
                'rules' => ['required', 'numeric', 'min:0']],
            'unit' => ['label' => 'หน่วย', 'type' => 'text', 'rules' => ['nullable', 'max:20']],
            'image' => ['label' => 'รูปภาพ (jpg, png, webp ไม่เกิน 5MB)', 'type' => 'image'],
        ];
    }
}
