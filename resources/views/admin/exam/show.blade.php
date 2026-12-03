{{-- EX-06 (บทเรียน) / EX-13 (หลักสูตร) --}}
@extends('admin.exam._layout')

@php
    $t = "admin/exam.$kind";
    $r = "admin.$kind-exams.";
    $lesson = $kind === 'lesson' ? $group->lesson : null;
    $course = $kind === 'lesson' ? $lesson?->course : $group->course;
    $stamp = fn ($date, $user) => trim(
        ($date ? \App\Support\DisplayDate::dateTime($date) : __('admin/exam.none'))
        .($user ? ' · '.__('admin/exam.show.by', ['name' => $user->username]) : '')
    );
    // ลิงก์ไปหน้าเลือกชุดข้อสอบของบทเรียน (LS-20) / หลักสูตร (CO-15)
    $usageLink = function (array $usage) use ($kind) {
        if ($kind === 'lesson') {
            return Route::has('admin.lessons.exams') && in_array($usage['type'], ['pre', 'post'], true)
                ? route('admin.lessons.exams', [$usage['parent_id'], $usage['type']]) : null;
        }

        return Route::has('admin.course-online.exams') ? route('admin.course-online.exams', $usage['parent_id']) : null;
    };
@endphp

@section('title', __("$t.show"))

@section('breadcrumb')
    @include('admin.exam._breadcrumb', ['items' => [
        [__("$t.title"), route($r.'index')],
        [\Illuminate\Support\Str::limit($group->group_title, 40), null],
    ]])
@endsection

@section('content')
<div class="exam-module">
    @include('admin.exam._flash')

    <div class="card card-outline card-primary mb-3">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <h3 class="card-title mb-0 me-auto">{{ $group->group_title }}</h3>
            <a href="{{ route($r.'edit', $group) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> {{ __('admin/exam.buttons.edit') }}</a>
            <form method="POST" action="{{ route($r.'destroy', $group) }}" class="d-inline"
                  data-confirm="{{ __("$t.confirm_delete", ['name' => $group->group_title]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> {{ __('admin/exam.buttons.delete') }}</button>
            </form>
        </div>
        <div class="card-body p-0">
            <table class="table detail-table mb-0">
                <tbody>
                    <tr>
                        <th scope="row">{{ __('admin/exam.show.course') }}</th>
                        <td>
                            @if ($course)
                                {{ $course->course_title }}
                                <span class="badge {{ $course->isTms() ? 'text-bg-info' : 'text-bg-secondary' }}">{{ $course->isTms() ? 'TMS' : 'LMS' }}</span>
                                @if ($kind === 'course' && $course->active !== 'y')
                                    <span class="badge text-bg-danger">{{ __("$t.parent_deleted") }}</span>
                                @endif
                            @else
                                {{ __('admin/exam.none') }}
                            @endif
                        </td>
                    </tr>
                    @if ($kind === 'lesson')
                        <tr>
                            <th scope="row">{{ __('admin/exam.show.lesson') }}</th>
                            <td>
                                {{ $lesson?->title ?? __('admin/exam.none') }}
                                @if ($lesson && $lesson->active !== 'y')
                                    <span class="badge text-bg-danger">{{ __("$t.parent_deleted") }}</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <th scope="row">{{ __('admin/exam.show.group_title') }}</th>
                        <td>{{ $group->group_title }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ __('admin/exam.show.questions') }}</th>
                        <td>
                            <span class="badge rounded-pill {{ $group->questions_count ? 'text-bg-primary' : 'text-bg-light border' }} me-2">{{ number_format($group->questions_count) }}</span>
                            @include('admin.exam._question-buttons', ['kind' => $kind, 'group' => $group])
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">{{ __('admin/exam.show.created') }}</th>
                        <td>{{ $stamp($group->create_date, $group->creator) }}</td>
                    </tr>
                    <tr>
                        <th scope="row">{{ __('admin/exam.show.updated') }}</th>
                        <td>{{ $stamp($group->update_date, $group->updater) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- บทเรียน / หลักสูตรที่เลือกใช้ชุดนี้ — ถ้าลบชุด รายการเหล่านี้จะถูกนำออกด้วย --}}
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0">{{ __("$t.usage_title") }} <span class="text-body-secondary small">({{ $usages->count() }})</span></h3>
        </div>
        @if ($usages->isEmpty())
            <div class="card-body text-body-secondary small">{{ __("$t.usage_empty") }}</div>
        @else
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __("$t.parent") }}</th>
                            <th>{{ __('admin/exam.show.usage_type') }}</th>
                            <th class="text-center">{{ __('admin/exam.show.usage_rows') }}</th>
                            <th class="col-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usages as $usage)
                            <tr>
                                <td>
                                    {{ $usage['title'] }}
                                    @unless ($usage['active'])
                                        <span class="badge text-bg-danger">{{ __("$t.parent_deleted") }}</span>
                                    @endunless
                                    @if ($usage['subtitle'])
                                        <div class="parent-sub text-body-secondary">{{ $usage['subtitle'] }}</div>
                                    @endif
                                </td>
                                <td>{{ __('admin/exam.exam_types.'.$usage['type']) }}</td>
                                <td class="text-center">{{ $usage['rows'] }}</td>
                                <td class="col-actions">
                                    @if ($usage['active'] && ($link = $usageLink($usage)))
                                        <a href="{{ $link }}" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/exam.buttons.open') }}">
                                            <i class="bi bi-box-arrow-up-right"></i><span class="visually-hidden">{{ __('admin/exam.buttons.open') }}</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <a href="{{ route($r.'index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> {{ __('admin/exam.buttons.back') }}</a>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
});
</script>
@endpush
