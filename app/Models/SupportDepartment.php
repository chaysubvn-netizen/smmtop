<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportDepartment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function issues()
    {
        return $this->hasMany(SupportIssue::class)->orderBy('order');
    }

    public function activeIssues()
    {
        return $this->hasMany(SupportIssue::class)->where('is_active', true)->orderBy('order');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
