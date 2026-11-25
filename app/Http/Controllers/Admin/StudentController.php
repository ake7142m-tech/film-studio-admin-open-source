<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Student;
use Illuminate\Validation\Rule;

class StudentController extends CrudController
{
    private const GRADES = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];

    protected function model(): string { return Student::class; }
    protected function prefix(): string { return 'students'; }
    protected function title(): string { return 'นักเรียน'; }
    protected function searchable(): array { return ['student_code', 'first_name', 'last_name', 'email', 'grade']; }

    protected function columns(): array
    {
        return [
            ['key' => 'student_code', 'label' => 'รหัส'],
            ['key' => 'first_name', 'label' => 'ชื่อ'],
            ['key' => 'last_name', 'label' => 'นามสกุล'],
            ['key' => 'grade', 'label' => 'ชั้น'],
            ['key' => 'email', 'label' => 'อีเมล'],
            ['key' => 'phone', 'label' => 'เบอร์โทร'],
        ];
    }

    protected function fields(?int $id = null): array
    {
        $grades = array_combine(self::GRADES, self::GRADES);

        return [
            'student_code' => ['label' => 'รหัสนักเรียน', 'type' => 'text',
                'rules' => ['required', 'max:20', Rule::unique('students', 'student_code')->ignore($id)]],
            'first_name' => ['label' => 'ชื่อ', 'type' => 'text', 'rules' => ['required', 'max:80']],
            'last_name' => ['label' => 'นามสกุล', 'type' => 'text', 'rules' => ['required', 'max:80']],
            'email' => ['label' => 'อีเมล', 'type' => 'email',
                'rules' => ['required', 'email', 'max:160', Rule::unique('students', 'email')->ignore($id)]],
            'phone' => ['label' => 'เบอร์โทร', 'type' => 'text', 'rules' => ['required', 'max:30']],
            'sex' => ['label' => 'เพศ', 'type' => 'select',
                'options' => ['Male' => 'ชาย', 'Female' => 'หญิง'],
                'rules' => ['required', Rule::in(['Male', 'Female'])]],
            'grade' => ['label' => 'ชั้น', 'type' => 'select', 'options' => $grades,
                'rules' => ['required', Rule::in(self::GRADES)]],
            'date_of_birth' => ['label' => 'วันเกิด', 'type' => 'date', 'rules' => ['required', 'date', 'before:today']],
            'address' => ['label' => 'ที่อยู่', 'type' => 'textarea', 'rules' => ['required', 'max:255']],
        ];
    }
}
