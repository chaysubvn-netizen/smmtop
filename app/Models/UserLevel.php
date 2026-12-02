<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class UserLevel extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'name',
        'display_name',
        'order',
        'min_deposit',
        'description',
        'benefits',
        'is_active',
    ];

    protected $casts = [
        'order' => 'integer',
        'min_deposit' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get users with this level
     */
    public function users()
    {
        return $this->hasMany(User::class, 'level', 'name');
    }

    /**
     * Get level by name
     */
    public static function getByName($name)
    {
        return static::where('name', $name)->where('is_active', true)->first();
    }

    /**
     * Get level by total deposit
     */
    public static function getLevelByDeposit($totalDeposit)
    {
        return static::where('is_active', true)
            ->where('min_deposit', '<=', $totalDeposit)
            ->orderBy('min_deposit', 'desc')
            ->first();
    }

    /**
     * Get all active levels ordered by order
     */
    public static function getActiveLevels()
    {
        return static::where('is_active', true)
            ->orderBy('order', 'asc')
            ->get();
    }

    /**
     * Đảm bảo 4 cấp bậc chính luôn tồn tại trong database
     * Tự động tạo nếu thiếu
     */
    public static function ensureDefaultLevels()
    {
        // 4 cấp bậc chính cố định
        $defaultLevels = [
            [
                'name' => 'dong',
                'display_name' => 'Đồng',
                'order' => 1,
                'min_deposit' => 0,
                'description' => 'Cấp bậc Đồng - Cấp bậc cơ bản',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'bac',
                'display_name' => 'Bạc',
                'order' => 2,
                'min_deposit' => 100000,
                'description' => 'Cấp bậc Bạc - Nạp từ 100,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'vang',
                'display_name' => 'Vàng',
                'order' => 3,
                'min_deposit' => 500000,
                'description' => 'Cấp bậc Vàng - Nạp từ 500,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
            [
                'name' => 'bach_kim',
                'display_name' => 'Bạch Kim',
                'order' => 4,
                'min_deposit' => 2000000,
                'description' => 'Cấp bậc Bạch Kim - Nạp từ 2,000,000 VNĐ',
                'benefits' => null,
                'is_active' => true,
            ],
        ];

        foreach ($defaultLevels as $levelData) {
            // Kiểm tra xem cấp bậc đã tồn tại chưa
            $existingLevel = static::where('name', $levelData['name'])->first();
            
            if (!$existingLevel) {
                // Nếu chưa tồn tại thì tạo mới
                static::create($levelData);
            } else {
                // Nếu đã tồn tại nhưng bị vô hiệu hóa hoặc thiếu thông tin, cập nhật lại
                $needsUpdate = false;
                $updateData = [];
                
                if ($existingLevel->is_active != $levelData['is_active']) {
                    $updateData['is_active'] = $levelData['is_active'];
                    $needsUpdate = true;
                }
                
                if ($existingLevel->order != $levelData['order']) {
                    $updateData['order'] = $levelData['order'];
                    $needsUpdate = true;
                }
                
                if ($existingLevel->display_name != $levelData['display_name']) {
                    $updateData['display_name'] = $levelData['display_name'];
                    $needsUpdate = true;
                }
                
                if ($existingLevel->description != $levelData['description']) {
                    $updateData['description'] = $levelData['description'];
                    $needsUpdate = true;
                }
                
                // Chỉ cập nhật min_deposit nếu chưa được set (null hoặc 0 và level không phải là dong)
                if ($existingLevel->min_deposit === null || ($existingLevel->min_deposit == 0 && $levelData['name'] != 'dong')) {
                    $updateData['min_deposit'] = $levelData['min_deposit'];
                    $needsUpdate = true;
                }
                
                if ($needsUpdate) {
                    $existingLevel->update($updateData);
                }
            }
        }
    }
}
