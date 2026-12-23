<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminController extends CrudController
{
    protected function model(): string { return Admin::class; }
    protected function prefix(): string { return 'admins'; }
    protected function title(): string { return 'ผู้ดูแลระบบ'; }
    protected function searchable(): array { return ['name', 'username', 'phone']; }

    protected function columns(): array
    {
        return [
            ['key' => 'id', 'label' => '#'],
            ['key' => 'name', 'label' => 'ชื่อ'],
            ['key' => 'username', 'label' => 'Username'],
            ['key' => 'phone', 'label' => 'เบอร์โทร'],
            ['key' => 'role', 'label' => 'บทบาท', 'type' => 'admin_role'],
        ];
    }

    protected function fields(?int $id = null): array
    {
        return [
            'name' => ['label' => 'ชื่อ', 'type' => 'text', 'rules' => ['required', 'min:3', 'max:100']],
            'phone' => ['label' => 'เบอร์โทร', 'type' => 'text', 'rules' => ['nullable', 'max:20']],
            'username' => ['label' => 'Username', 'type' => 'text',
                'rules' => ['required', 'max:100', Rule::unique('admins', 'username')->ignore($id)]],
            'role' => ['label' => 'บทบาท', 'type' => 'select', 'default' => 'content_manager', 'options' => [
                'owner' => 'เจ้าของระบบ', 'content_manager' => 'ผู้จัดการเนื้อหา', 'billing_manager' => 'ผู้จัดการการชำระเงิน',
            ], 'rules' => ['required', Rule::in(['owner', 'content_manager', 'billing_manager'])]],
            'password' => ['label' => 'รหัสผ่าน', 'type' => 'password',
                'help' => $id ? 'เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยนรหัสผ่าน' : null,
                'rules' => $id ? ['nullable', 'min:8'] : ['required', 'min:8']],
        ];
    }

    protected function deleteBlockedReason(Model $row): ?string
    {
        if ($row->getKey() === Auth::guard('admin')->id()) {
            return 'ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้';
        }
        if (Admin::count() <= 1) {
            return 'ต้องมีผู้ดูแลระบบอย่างน้อย 1 คน';
        }
        return null;
    }
}
