{{-- ตาราง ผู้เรียน × หลักสูตร / บทเรียน — ใช้ทั้งหน้าจอ ($mode = screen) และ Excel / PDF (RP-04, RP-07, RP-12, RP-13) --}}
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.';
    $icons = ['pass' => 'bi-check-circle-fill', 'learning' => 'bi-hourglass-split', 'not_started' => 'bi-dash-circle'];
    $colors = ['pass' => '#0d6efd', 'learning' => '#198754', 'not_started' => '#dc3545'];
    $statusHtml = [];
    foreach ($colors as $key => $color) {
        $label = e(__($t.'status.'.$key));
        $statusHtml[$key] = $screen
            ? '<span class="report-status report-status--'.$key.'"><i class="bi '.$icons[$key].'" aria-hidden="true"></i> '.$label.'</span>'
            : '<b style="color:'.$color.'">'.$label.'</b>';
    }
    $colspan = 4 + max(1, $matrix->columnCount()) + ($matrix->showPassDate ? 1 : 0);
@endphp
<table @if ($screen) class="table table-bordered table-sm table-hover align-middle report-table mb-0" @else border="1" cellspacing="0" cellpadding="4" class="report-table" @endif>
    <thead>
        <tr>
            <th rowspan="2" class="text-center">{{ __($t.'table.no') }}</th>
            <th rowspan="2" class="text-center">{{ __($t.'table.employee_id') }}</th>
            <th rowspan="2" class="text-center">{{ __($t.'table.name') }}</th>
            <th rowspan="2" class="text-center">{{ __($t.'table.email') }}</th>
            @forelse ($matrix->groups as $group)
                <th colspan="{{ max(1, count($group['columns'])) }}" class="report-group text-center">
                    {{ $group['title'] }}
                    @if ($screen && $group['badge'])
                        <span class="badge text-bg-light border fw-normal">{{ $group['badge'] }}</span>
                    @endif
                </th>
            @empty
                <th class="text-center">{{ __($t.'table.no_columns') }}</th>
            @endforelse
            @if ($matrix->showPassDate)
                <th rowspan="2" class="text-center">{{ __($t.'table.pass_date') }}</th>
            @endif
        </tr>
        <tr>
            @foreach ($matrix->groups as $group)
                @forelse ($group['columns'] as $column)
                    <th class="report-col text-center">
                        {{ $column['title'] }}
                        @if ($screen && ! empty($column['badge']))
                            <small class="d-block text-body-secondary fw-normal">{{ $column['badge'] }}</small>
                        @endif
                    </th>
                @empty
                    <th class="text-center">{{ __($t.'table.no_columns') }}</th>
                @endforelse
            @endforeach
            @if ($matrix->groups === [])
                <th></th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse ($matrix->rows as $row)
            <tr>
                <td class="text-center">{{ $matrix->firstNumber + $loop->index }}</td>
                <td class="text">{{ $row->employee_id }}</td>
                <td class="report-name">{{ \App\Services\Report\LearnerQuery::displayName($row) }}</td>
                <td class="text">{{ $row->email }}</td>
                @foreach ($matrix->groups as $group)
                    @forelse ($group['columns'] as $column)
                        <td class="text-center">{!! $statusHtml[$matrix->cell($row->id, $column['key'])['status'] ?? 'not_started'] !!}</td>
                    @empty
                        <td></td>
                    @endforelse
                @endforeach
                @if ($matrix->groups === [])
                    <td></td>
                @endif
                @if ($matrix->showPassDate)
                    @php $passDate = $matrix->passDate($row->id); @endphp
                    <td class="text-center text-nowrap">{{ $passDate ? $options->date($passDate) : '-' }}</td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $colspan }}" class="text-center text-body-secondary py-4">{{ __($t.'table.no_data') }}</td>
            </tr>
        @endforelse
    </tbody>
</table>
