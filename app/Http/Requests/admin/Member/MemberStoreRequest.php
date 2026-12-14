<?php

namespace App\Http\Requests\admin\Member;

/** MB-03 / MB-04 ฟอร์มเพิ่มสมาชิก — ไม่มีช่องรหัสผ่าน (รหัสเริ่มต้น = อีเมล แบบ Yii) */
class MemberStoreRequest extends MemberRequest
{
    protected function memberId(): ?int
    {
        return null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->commonRules();
    }
}
