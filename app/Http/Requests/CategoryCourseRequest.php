<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ฟอร์มส่งมาเป็น
 *   ฟิลด์ร่วม : cate_show, special_category, file
 *   ภาษาไทย  : th[cate_title], th[cate_short_detail], th[cate_detail]
 *   อังกฤษ   : en[cate_title], en[cate_short_detail], en[cate_detail]
 */
class CategoryCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // สิทธิ์เช็กที่ middleware ensureIsAdmin แล้ว
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cate_show' => $this->boolean('cate_show') ? 1 : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            // ใช้ร่วมกัน
            'cate_show'        => ['required', Rule::in([0, 1])],
            'special_category' => ['nullable', 'string', 'max:255'],
            'file'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],

            // ภาษาไทย (บังคับ)
            'th'                   => ['required', 'array'],
            'th.cate_title'        => ['required', 'string', 'max:255'],
            'th.cate_short_detail' => ['nullable', 'string', 'max:255'],
            'th.cate_detail'       => ['nullable', 'string'],

            // ภาษาอังกฤษ (ไม่บังคับ แต่ถ้ากรอกรายละเอียดต้องมีชื่อหมวด)
            'en'                   => ['nullable', 'array'],
            'en.cate_title'        => ['nullable', 'required_with:en.cate_short_detail,en.cate_detail', 'string', 'max:255'],
            'en.cate_short_detail' => ['nullable', 'string', 'max:255'],
            'en.cate_detail'       => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        $t = fn (string $key) => __('admin/category_course.' . $key);

        $attributes = [
            'cate_show'        => $t('cate_show'),
            'special_category' => $t('special_category'),
            'file'             => $t('image'),
        ];

        // th.cate_title => "ชื่อหมวด (ภาษาไทย)" / "Category name (Thai)"
        foreach (['th', 'en'] as $lang) {
            foreach (['cate_title', 'cate_short_detail', 'cate_detail'] as $field) {
                $attributes["{$lang}.{$field}"] = __('admin/category_course.field_lang', [
                    'field' => $t($field),
                    'lang'  => $t('lang_' . $lang),
                ]);
            }
        }

        return $attributes;
    }
}
