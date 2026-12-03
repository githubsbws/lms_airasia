<?php

namespace App\Http\Requests\admin\Course;

use App\Models\CourseOnline;
use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ฟอร์มเพิ่ม / แก้ไขบทเรียน */
class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // สิทธิ์ตรวจที่ middleware ensureIsAdmin
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->title) ? trim($this->title) : $this->title,
            'status' => $this->input('status') === 'y' ? 'y' : 'n',
        ]);
    }

    public function rules(): array
    {
        $token = ['string', 'regex:/^[A-Za-z0-9]{40}$/'];

        return [
            'course_id' => ['required', 'integer', Rule::exists(CourseOnline::class, 'course_id')->where('active', 'y')],
            'title' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:255'],
            'cate_percent' => ['required', 'numeric', 'between:0,100'],
            'cate_amount' => ['required', 'integer', 'min:0', 'max:999'],
            'time_test' => ['required', 'integer', 'min:0', 'max:9999'],
            'content' => ['nullable', 'string'],
            'type' => ['required', Rule::in(Lesson::TYPES)],
            'status' => ['required', Rule::in(['y', 'n'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,gif,png', 'max:5120'],
            'uploads' => ['nullable', 'array:video,pdf,doc,scorm'],
            'uploads.video.*' => $token,
            'uploads.pdf.*' => $token,
            'uploads.doc.*' => $token,
            'uploads.scorm' => ['nullable', 'array', 'max:1'],
            'uploads.scorm.*' => $token,
        ];
    }

    public function attributes(): array
    {
        return trans('admin/lesson.attributes');
    }
}
