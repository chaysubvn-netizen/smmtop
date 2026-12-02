<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class DepositConfig extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'invoice_content_template',
        'invoice_expire_minutes',
        'min_amount',
        'max_amount',
        'is_active',
    ];

    protected $casts = [
        'invoice_expire_minutes' => 'integer',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get active config
     */
    public static function getActive()
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Generate random invoice content
     */
    public function generateInvoiceContent()
    {
        $template = $this->invoice_content_template;
        
        // Replace placeholders
        $random = rand(100000, 999999);
        $template = str_replace('{random}', $random, $template);
        $template = str_replace('{date}', date('dmy'), $template);
        $template = str_replace('{time}', date('His'), $template);
        
        return $template;
    }
}
