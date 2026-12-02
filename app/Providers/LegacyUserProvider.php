<?php

namespace App\Providers;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LegacyUserProvider extends EloquentUserProvider
{
    /**
     * Validate a user against the given credentials.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @return bool
     */
    public function validateCredentials(UserContract $user, array $credentials)
    {
        $plain = $credentials['password'];

        // Dành cho mật khẩu cũ:
        // Nếu user có biến 'konkac' (hoặc cột tương ứng) và mật khẩu bắt đầu bằng $argon2id$ (hoặc chưa nâng cấp)
        if ($user instanceof \Illuminate\Database\Eloquent\Model && !empty($user->konkac)) {
            $daubuoi = env('BUOM_TO', '');
            $saltedPassword = $user->konkac . $plain . $daubuoi;

            // Kiểm tra theo format cũ
            if (password_verify($saltedPassword, $user->getAuthPassword())) {
                // TỰ ĐỘNG NÂNG CẤP MẬT KHẨU LÊN CHUẨN MỚI
                // Mã hóa lại thành Bcrypt/Argon2id chuẩn mới, xóa bỏ konkac rườm rà
                $user->password = Hash::make($plain);
                $user->konkac = null; // Xóa salt cũ sau khi đã lưu dạng chuẩn mới
                $user->save();

                return true;
            }
        }

        // Kiểm tra theo chuẩn Laravel mặc định
        return parent::validateCredentials($user, $credentials);
    }
}
