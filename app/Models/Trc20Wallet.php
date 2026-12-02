<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasSiteScope;

class Trc20Wallet extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'address',
        'qr_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relationship with deposits (nếu thêm fk, hiện tại ta mượn bank_id hoặc tạo field mới, 
     * tạm thời dùng bank_id nhưng type là card_source/trc20).
     */
}
