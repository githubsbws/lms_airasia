<?php

namespace App\Http\Requests\admin\Course;

use App\Models\Grouptesting;
use App\Models\Lesson;
use App\Models\Manage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** เลือกชุดข้อสอบก่อน/หลังเรียน (เพิ่ม) และแก้จำนวนข้อสอบที่แสดง (แก้ไข) */
class ManageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function isUpdate(): bool
    {
        return $this->route('manage') instanceof Manage;
    }

    private function lessonId(): int
    {
        return $this->isUpdate() ? (int) $this->route('manage')->id : (int) $this->route('lesson')->id;
    }

    public function rules(): array
    {
        $rules = ['manage_row' => ['required', 'integer', 'min:1']];

        if (! $this->isUpdate()) {
            $rules['group_id'] = [
                'required', 'integer',
                Rule::exists(Grouptesting::class, 'group_id')->where('lesson_id', $this->lessonId())->where('active', 'y'),
            ];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $groupId = $this->isUpdate() ? (int) $this->route('manage')->group_id : $this->integer('group_id');
            $count = Manage::questionCount($groupId);

            if ($this->integer('manage_row') > $count) {
                $validator->errors()->add('manage_row', __('admin/lesson.exams.too_many', ['count' => $count]));
            }

            if (! $this->isUpdate()) {
                $exists = Manage::query()->active()
                    ->where('id', $this->lessonId())
                    ->where('type', $this->route('type'))
                    ->where('group_id', $groupId)
                    ->exists();
                if ($exists) {
                    $validator->errors()->add('group_id', __('admin/lesson.exams.duplicate'));
                }
            }
        }];
    }

    public function attributes(): array
    {
        return trans('admin/lesson.attributes');
    }
}
