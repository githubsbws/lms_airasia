<?php

namespace App\Http\Requests\admin\Member;

use App\Services\Member\MemberOptions;
use App\Services\Member\MemberQuery;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * กฎกลางของฟอร์มเพิ่ม / แก้ไขสมาชิก (MB-03, MB-10)
 * แทน rules ของ Yii User (checkEmail) + Profile (required, validateIdCard, checkunique_iden)
 */
abstract class MemberRequest extends FormRequest
{
    public const ID_CARD = 1;
    public const PASSPORT = 2;

    public function authorize(): bool
    {
        return true; // สิทธิ์แอดมินเช็กที่ middleware ของ route
    }

    /** id ของสมาชิกที่กำลังแก้ไข (เพิ่มใหม่ = null) */
    abstract protected function memberId(): ?int;

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $identification = $this->input('identification');

        // ค่าที่ไม่ใช่ข้อความ (เช่น ส่งมาเป็น array) ปล่อยให้กฎ string ตีกลับ
        if (is_string($identification)) {
            // บัตรประชาชน: ตัดขีด / ช่องว่าง; พาสปอร์ต: ตัดช่องว่าง + ตัวพิมพ์ใหญ่
            $identification = $this->idType() === self::ID_CARD
                ? preg_replace('/[\s-]+/u', '', $identification)
                : mb_strtoupper(preg_replace('/\s+/u', '', $identification));
        }

        $this->merge([
            'email' => is_string($email) ? trim($email) : $email,
            'identification' => $identification,
        ]);
    }

    /** ประเภทบัตรที่ส่งมา (1 / 2) — ค่าอื่น = null */
    protected function idType(): ?int
    {
        $type = $this->input('type_iden');

        return is_scalar($type) && in_array((string) $type, ['1', '2'], true) ? (int) $type : null;
    }

    /** @return array<string, mixed> */
    protected function commonRules(): array
    {
        $options = app(MemberOptions::class);
        $query = app(MemberQuery::class);

        $rules = [
            'email' => ['bail', 'required', 'string', 'email', 'max:128',
                function (string $attribute, mixed $value, Closure $fail) use ($query) {
                    if ($query->emailTaken((string) $value, $this->memberId())) {
                        $fail(__('admin/member.validation.email_taken'));
                    }
                }],
            'type_iden' => ['required', Rule::in([(string) self::ID_CARD, (string) self::PASSPORT])],
            'identification' => ['bail', 'required', 'string', 'max:50',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->idType() === self::ID_CARD && ! self::validThaiId((string) $value)) {
                        $fail(__('admin/member.validation.thai_id'));
                    }
                },
                function (string $attribute, mixed $value, Closure $fail) use ($query) {
                    if ($query->identificationTaken((string) $value, $this->memberId())) {
                        $fail(__($this->idType() === self::PASSPORT
                            ? 'admin/member.validation.passport_taken'
                            : 'admin/member.validation.id_taken'));
                    }
                }],
            'firstname' => ['required', 'string', 'max:50'],
            'lastname' => ['required', 'string', 'max:50'],
            'tel' => ['nullable', 'string', 'max:255'],
        ];

        foreach (['title' => 'title_id', 'division' => 'division_id', 'department' => 'department_id', 'station' => 'station_id'] as $kind => $field) {
            if ($options->available($kind)) {
                $rules[$field] = ['bail', 'nullable', 'integer',
                    function (string $attribute, mixed $value, Closure $fail) use ($options, $kind) {
                        if (! $options->exists($kind, $value)) {
                            $fail(__('admin/member.validation.not_found'));
                        }
                    }];
            }
        }

        return $rules;
    }

    /** เลขบัตรประชาชน 13 หลัก + หลักตรวจสอบ (Yii validateIdCard เช็กเฉพาะเมื่อยาว 13 ตัว — 12 หลักผ่านได้) */
    public static function validThaiId(string $value): bool
    {
        if (! preg_match('/^\d{13}$/', $value)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $value[$i] * (13 - $i);
        }

        return (11 - ($sum % 11)) % 10 === (int) $value[12];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return __('admin/member.attributes');
    }
}
