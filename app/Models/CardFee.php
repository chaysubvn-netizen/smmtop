<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class CardFee extends Model
{
    use HasSiteScope;
    protected $fillable = [
        'site_id',
        'source_id',
        'telco',
        'value',
        'fees',
        'penalty',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'value' => 'float',
        'fees' => 'float',
        'penalty' => 'float',
    ];

    public function source()
    {
        return $this->belongsTo(CardSource::class, 'source_id');
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
