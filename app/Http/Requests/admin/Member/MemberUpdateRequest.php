<?php

namespace App\Http\Requests\admin\Member;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** MB-10 ฟอร์มแก้ไขสมาชิก — เพิ่มรหัสผ่านใหม่ (ไม่บังคับ), สถานะ, สิทธิ์ */
class MemberUpdateRequest extends MemberRequest
{
    protected function memberId(): ?int
    {
        return (int) $this->route('member');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->commonRules() + [
            'new_password' => ['nullable', 'string', 'min:4', 'max:128', 'confirmed'],
            'status' => ['required', Rule::in(['0', '1'])],
            'superuser' => ['required', Rule::in(['0', '1'])],
        ];
    }

    /** แก้ไขบัญชีของตัวเอง: ห้ามระงับ / ลดสิทธิ์ตัวเอง (กันล็อกตัวเองออกจากหลังบ้าน) */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ((int) $this->user()?->getAuthIdentifier() !== $this->memberId()) {
                    return;
                }

                if ($this->input('status') === '0') {
                    $validator->errors()->add('status', __('admin/member.validation.self_status'));
                }

                if ($this->input('superuser') === '0') {
                    $validator->errors()->add('superuser', __('admin/member.validation.self_role'));
                }
            },
        ];
    }
}
