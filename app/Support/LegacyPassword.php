<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * รหัสผ่านแบบเดียวกับ Yii UserModule::encrypting() (MB-25)
 *
 * ค่าเริ่มต้น md5 = รูปแบบเดียวกับรหัสของผู้ใช้เดิมทุกคนใน tbl_users
 * ถ้าหน้า login ของ Laravel ตรวจด้วย Hash::check ให้ตั้ง MEMBER_PASSWORD_HASH=bcrypt
 */
final class LegacyPassword
{
    public static function hash(string $plain): string
    {
        return match (config('member.password_hash', 'md5')) {
            'bcrypt' => Hash::make($plain),
            default => md5($plain),
        };
    }

    /** activkey ของ yii-user (ไม่ได้ใช้ใน Laravel แต่เติมไว้ให้ระบบหน้าบ้านเดิม) */
    public static function activationKey(): string
    {
        return md5(microtime(true).Str::random(16));
    }
}
