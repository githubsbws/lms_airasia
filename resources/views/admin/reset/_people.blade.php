{{--
    RS-02 / RS-04 / RS-05: ตารางรายชื่อผู้เรียน + ปุ่ม Reset รายคน (ใช้ร่วมกันทั้ง 3 แบบ)

    ตัวแปร:
      $people        LengthAwarePaginator ของแถว (id, username, email, firstname, lastname)
      $stats         ['lessons' => [user_id => n], 'exams' => [user_id => n]]
      $heading       หัวตาราง
      $courseId      จำกัดหน้าต่าง Reset เฉพาะรายวิชานี้ (null = ทุกรายวิชา)
      $registerDates (ไม่บังคับ) [user_id => Carbon] — แสดงคอลัมน์วันที่ลงทะเบียน
      $filtered      (ไม่บังคับ) มีการค้นชื่ออยู่หรือไม่ — ใช้เลือกข้อความตอนไม่พบ
--}}
@php
    $showRegister = isset($registerDates);
    $scope = $courseId ? ['course_id' => $courseId] : [];
    $perPageOptions = config('reset.per_page_options', [10, 20, 50, 100]);
@endphp

<div class="card mb-3">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <h3 class="card-title mb-0 me-2">{{ $heading }}</h3>
        <span class="badge text-bg-secondary">{{ __('admin/reset.table.total', ['count' => number_format($people->total())]) }}</span>
        <div class="ms-auto d-flex align-items-center gap-2 small">
            <label for="reset-per-page" class="mb-0">{{ __('admin/reset.table.per_page') }}</label>
            <select id="reset-per-page" name="per_page" form="reset-search" class="form-select form-select-sm w-auto" data-autosubmit>
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($option === $perPage)>{{ $option }}</option>
                @endforeach
            </select>
            <span>{{ __('admin/reset.table.rows') }}</span>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0 reset-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4.5rem">{{ __('admin/reset.columns.no') }}</th>
                        <th>{{ __('admin/reset.columns.name') }}</th>
                        <th>{{ __('admin/reset.columns.account') }}</th>
                        @if ($showRegister)
                            <th class="text-nowrap">{{ __('admin/reset.columns.register_date') }}</th>
                        @endif
                        <th class="text-center text-nowrap">{{ __('admin/reset.columns.learn') }}</th>
                        <th class="text-center text-nowrap">{{ __('admin/reset.columns.exam') }}</th>
                        <th class="text-center">{{ __('admin/reset.columns.history') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($people as $row)
                        @php
                            $name = \App\Services\Reset\ResetData::displayName($row);
                            $lessonCount = $stats['lessons'][$row->id] ?? 0;
                            $examCount = $stats['exams'][$row->id] ?? 0;
                        @endphp
                        <tr data-user-row="{{ $row->id }}">
                            <td class="text-center">{{ $people->firstItem() + $loop->index }}</td>
                            <td class="reset-name">{{ $name }}</td>
                            <td class="reset-account">
                                @if ($row->username)
                                    <div>{{ $row->username }}</div>
                                @endif
                                @if ($row->email && $row->email !== $row->username)
                                    <div>{{ $row->email }}</div>
                                @endif
                            </td>
                            @if ($showRegister)
                                <td class="text-nowrap">
                                    {{ isset($registerDates[$row->id]) ? \App\Support\DisplayDate::date($registerDates[$row->id]) : '-' }}
                                </td>
                            @endif
                            <td class="text-center">
                                @if ($lessonCount > 0)
                                    <button type="button" class="btn btn-sm btn-danger text-nowrap" data-reset-open="learn"
                                            data-url="{{ route('admin.reset.users.learn-options', ['user' => $row->id] + $scope) }}"
                                            data-title="{{ __('admin/reset.dialog.learn_title', ['name' => $name]) }}">
                                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('admin/reset.buttons.reset') }}
                                        <span class="badge text-bg-light ms-1">{{ __('admin/reset.count.lessons', ['count' => $lessonCount]) }}</span>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled
                                            title="{{ __('admin/reset.count.none') }}">
                                        {{ __('admin/reset.buttons.reset') }}
                                    </button>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($examCount > 0)
                                    <button type="button" class="btn btn-sm btn-danger text-nowrap" data-reset-open="exam"
                                            data-url="{{ route('admin.reset.users.exam-options', ['user' => $row->id] + $scope) }}"
                                            data-title="{{ __('admin/reset.dialog.exam_title', ['name' => $name]) }}">
                                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('admin/reset.buttons.reset') }}
                                        <span class="badge text-bg-light ms-1">{{ __('admin/reset.count.courses', ['count' => $examCount]) }}</span>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled
                                            title="{{ __('admin/reset.count.none') }}">
                                        {{ __('admin/reset.buttons.reset') }}
                                    </button>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-nowrap" data-reset-open="history"
                                        data-url="{{ route('admin.reset.users.history', ['user' => $row->id]) }}"
                                        data-title="{{ __('admin/reset.dialog.history_title', ['name' => $name]) }}">
                                    <i class="bi bi-clock-history"></i> {{ __('admin/reset.buttons.history') }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showRegister ? 7 : 6 }}" class="text-center text-body-secondary py-4">
                                {{ ! empty($filtered) ? __('admin/reset.table.empty_filtered') : __('admin/reset.table.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($people->hasPages())
        <div class="card-footer d-flex justify-content-end">
            {{ $people->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
