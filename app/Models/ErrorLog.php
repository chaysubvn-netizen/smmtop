<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErrorLog extends Model
{
    protected $fillable = ['user_id', 'site_id', 'request_id', 'exception_class', 'message', 'file', 'line', 'url', 'method', 'ip_address', 'user_agent', 'status_code', 'context'];

    protected $casts = ['context' => 'array'];
}
