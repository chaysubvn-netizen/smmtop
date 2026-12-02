<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Passkey extends Model
{
    protected $fillable = ['user_id', 'credential_hash', 'credential_id', 'public_key', 'sign_count', 'name'];
}
