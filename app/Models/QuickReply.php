<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class QuickReply extends Model
{
    use HasSiteScope;

    protected $fillable = [
        'site_id',
        'command',
        'content',
        'admin_id',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
