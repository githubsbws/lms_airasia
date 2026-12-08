<?php

namespace App\Http\Requests\admin\Reset;

use App\Services\Reset\ResetData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * ส่วนกลางของฟอร์ม Reset (สาเหตุ + ยืนยันด้วยอีเมลของแอดมิน)
 *
 * แทน Yii: swal ให้กรอกอีเมล → Reset/confirmPass (เทียบกับ users.email ของแอดมิน)
 *          → swal ให้กรอกสาเหตุ → saveresetlearn / saveresetexam
 * ตอนนี้ตรวจทั้งหมดในคำขอเดียวฝั่งเซิร์ฟเวอร์ (เดิมเรียก saveReset* ตรง ๆ ได้โดยไม่ผ่าน confirmPass)
 */
abstract class ResetRequest extends FormRequest
{
    public const DESCRIPTION_MAX = 255;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => trim((string) $this->input('description', '')),
            'confirm_email' => trim((string) $this->input('confirm_email', '')),
            'course_id' => $this->filled('course_id') ? $this->input('course_id') : null,
        ]);
    }

    /** กฎที่ใช้ร่วมกัน */
    protected function commonRules(): array
    {
        return [
            'course_id' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:'.self::DESCRIPTION_MAX],
            'confirm_email' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $own = (string) ($this->user()?->email ?? '');

                    if ($own === '') {
                        $fail(__('admin/reset.validation.no_own_email'));

                        return;
                    }

                    if (mb_strtolower($own) !== mb_strtolower((string) $value)) {
                        $fail(__('admin/reset.validation.confirm_email'));
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return __('admin/reset.attributes');
    }

    /** ผู้เรียนที่กำลังจะ Reset (route {user}) */
    public function targetUserId(): int
    {
        $user = $this->route('user');

        return (int) (is_object($user) ? $user->getKey() : $user);
    }

    /** รายวิชาที่จำกัดไว้ (หน้าแบบที่ 1 / 2 ส่ง course_id มา) */
    public function scopeCourseId(): ?int
    {
        $id = $this->validated('course_id');

        return $id ? (int) $id : null;
    }

    protected function resetData(): ResetData
    {
        return app(ResetData::class);
    }
}
