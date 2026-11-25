<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = ['student_code', 'first_name', 'last_name', 'email', 'phone', 'sex', 'grade', 'date_of_birth', 'address'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date:Y-m-d'];
    }
}
