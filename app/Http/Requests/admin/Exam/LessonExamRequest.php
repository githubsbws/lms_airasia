<?php

namespace App\Http\Requests\admin\Exam;

use App\Models\Lesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * ฟอร์มชุดข้อสอบบทเรียน (EX-04, EX-05)
 */
class LessonExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // สิทธิ์ตรวจที่ middleware auth + ensureIsAdmin แล้ว
    }

    /**
     * บทเรียนที่เลือกได้: บทเรียน active (ไม่ใช่แถวภาษาอื่น) ที่หลักสูตรยัง active
     * ใช้ทั้งสร้างตัวเลือกในฟอร์มและตรวจค่าที่ส่งมา ให้ตรงกันเสมอ
     */
    public static function lessonsQuery(): Builder
    {
        return Lesson::query()
            ->active()
            ->roots()
            ->whereHas('course', fn (Builder $q) => $q->active()->roots());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'group_title' => trim((string) $this->input('group_title', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'lesson_id' => ['required', 'integer'],
            'group_title' => ['required', 'string', 'max:250'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('lesson_id')) {
                    return;
                }
                if (! static::lessonsQuery()->whereKey($this->integer('lesson_id'))->exists()) {
                    $validator->errors()->add(
                        'lesson_id',
                        __('validation.exists', ['attribute' => $this->attributes()['lesson_id']])
                    );
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'lesson_id' => __('admin/exam.attributes.lesson_id'),
            'group_title' => __('admin/exam.attributes.group_title'),
        ];
    }
}
