<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'support_department_id',
        'name',
        'description',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(SupportDepartment::class, 'support_department_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
