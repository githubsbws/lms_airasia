<?php

namespace App\Http\Requests\admin\Course;

use App\Services\LessonFileService;
use App\Services\ScormArchive;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/** อัปโหลดไฟล์ทีละไฟล์จากหน้าฟอร์มบทเรียน (แทน actionUploadifive* เดิม) */
class LessonUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kind = $this->route('kind');
        $cfg = LessonFileService::KINDS[$kind];

        return [
            'file' => [
                'required', 'file',
                'extensions:'.implode(',', $cfg['extensions']),
                'max:'.config("lesson.max_upload_kb.{$kind}"),
                // เนื้อไฟล์ต้องตรงกับชนิด (กันไฟล์อื่นที่แค่เปลี่ยนนามสกุล)
                function (string $attribute, mixed $value, Closure $fail) use ($kind) {
                    if ($value instanceof UploadedFile && ! LessonFileService::mimeAllowed($kind, $value->getMimeType())) {
                        $fail(__('admin/lesson.upload.wrong_content'));
                    }
                },
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->route('kind') === 'scorm') {
                $error = app(ScormArchive::class)->validate($this->file('file')->getRealPath());
                if ($error !== null) {
                    $validator->errors()->add('file', $error);
                }
            }
        }];
    }

    public function attributes(): array
    {
        return ['file' => __('admin/lesson.attributes.file')];
    }
}
