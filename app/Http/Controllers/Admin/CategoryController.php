<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Category;
use Illuminate\Validation\Rule;

class CategoryController extends CrudController
{
    protected function model(): string { return Category::class; }
    protected function prefix(): string { return 'genres'; }
    protected function title(): string { return 'หมวดหมู่ / แนวหนัง'; }
    protected function searchable(): array { return ['name', 'slug', 'description']; }

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => 'ภาพหมวดหมู่', 'type' => 'image'],
            ['key' => 'name', 'label' => 'ชื่อหมวดหมู่'],
            ['key' => 'slug', 'label' => 'Slug'],
            ['key' => 'is_active', 'label' => 'สถานะ', 'type' => 'active'],
        ];
    }

    protected function fields(?int $id = null): array
    {
        return [
            'name' => ['label' => 'ชื่อหมวดหมู่', 'type' => 'text',
                'rules' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($id)]],
            'slug' => ['label' => 'Slug สำหรับ URL', 'type' => 'text',
                'help' => 'ใช้ภาษาอังกฤษ ตัวเลข และขีดกลาง เช่น action, science-fiction',
                'rules' => ['required', 'alpha_dash', 'max:140', Rule::unique('categories', 'slug')->ignore($id)]],
            'description' => ['label' => 'คำอธิบาย', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
            'image' => ['label' => 'ภาพหมวดหมู่', 'type' => 'image'],
            'is_active' => ['label' => 'แสดงในหน้าบ้าน', 'type' => 'select', 'default' => '1',
                'options' => ['1' => 'เปิดใช้งาน', '0' => 'ปิดใช้งาน'], 'rules' => ['required', 'boolean']],
        ];
    }
}
