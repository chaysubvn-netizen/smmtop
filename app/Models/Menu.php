<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class Menu extends Model
{
    use HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'href',
        'icon',
        'position',
        'order',
        'status',
        'target',
        'content',
        'parent_id',
    ];

    protected $casts = [
        'status' => 'boolean',
        'order' => 'integer',
        'position' => 'integer',
        'parent_id' => 'integer',
    ];

    /**
     * Get menus by position
     */
    public static function getByPosition($position, $status = true)
    {
        $query = static::where('position', $position)
            ->where('parent_id', 0)
            ->orderBy('order', 'asc');
            
        if ($status !== null) {
            $query->where('status', $status);
        }
        
        return $query->get();
    }

    /**
     * Get all active menus
     */
    public static function getActiveMenus()
    {
        return static::where('status', true)
            ->where('parent_id', 0)
            ->orderBy('position', 'asc')
            ->orderBy('order', 'asc')
            ->get();
    }

    /**
     * Children menus
     */
    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->where('status', true)->orderBy('order', 'asc');
    }

    /**
     * Parent menu
     */
    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }
}
