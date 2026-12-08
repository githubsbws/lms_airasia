{{-- หัวเนื้อหาหน้าต่าง: ผู้เรียน + รายวิชาที่จำกัดไว้ (ถ้ามี) --}}
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <i class="bi bi-person-circle fs-5 text-body-secondary"></i>
    <strong>{{ \App\Services\Reset\ResetData::displayName($person) }}</strong>
    @if ($person->username || $person->email)
        <span class="text-body-secondary small">
            {{ collect([$person->username, $person->email])->filter()->unique()->implode(' · ') }}
        </span>
    @endif
    @if (! empty($scopeCourse))
        <span class="badge text-bg-primary ms-md-auto text-wrap text-start">
            {{ __('admin/reset.dialog.scope', ['course' => $scopeCourse->course_title]) }}
        </span>
    @endif
</div>
