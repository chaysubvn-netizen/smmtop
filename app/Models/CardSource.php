<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class CardSource extends Model
{
    use HasSiteScope;
    protected $fillable = [
        'site_id',
        'name',
        'web_url',
        'partner_id',
        'partner_key',
        'binance_id',
        'account_name',
        'api_token',
        'qr_code_url',
        'is_active',
    ];

    protected $hidden = [
        'partner_id',
        'partner_key',
        'api_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'partner_key' => 'encrypted',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function fees()
    {
        return $this->hasMany(CardFee::class, 'source_id');
    }
}
