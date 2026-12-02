<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class StrongPassword implements Rule
{
    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $minLength = 8;
        
        // Check length
        if (strlen($value) < $minLength) {
            return false;
        }
        
        // Must contain at least one uppercase letter
        if (!preg_match('/[A-Z]/', $value)) {
            return false;
        }
        
        // Must contain at least one lowercase letter
        if (!preg_match('/[a-z]/', $value)) {
            return false;
        }
        
        // Must contain at least one number
        if (!preg_match('/[0-9]/', $value)) {
            return false;
        }
        
        // Must contain at least one special character
        if (!preg_match('/[^A-Za-z0-9]/', $value)) {
            return false;
        }
        
        // Check for common weak passwords
        $commonPasswords = [
            'password', 'password123', 'admin123', '12345678',
            'qwerty', 'abc123', 'letmein', 'welcome', 'monkey',
            '1234567890', 'password1', 'admin', 'root', 'toor'
        ];
        
        if (in_array(strtolower($value), $commonPasswords)) {
            return false;
        }
        
        // Check for repeated characters (e.g., "aaaaaa")
        if (preg_match('/(.)\1{4,}/', $value)) {
            return false;
        }
        
        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Mật khẩu phải có ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt.';
    }
}

