<?php

namespace App\Http\Controllers\admin\Report;

use App\Services\Report\ClosedSchedules;
use App\Services\Report\LearnerQuery;
use App\Services\Report\ReportExporter;
use App\Services\Report\ReportFilters as F;
use App\Services\Report\ReportOptions;
use App\Services\Report\ReportScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * รายงานภาพรวมของหลักสูตร — Schedule ที่ปิดแล้ว (RP-28 … RP-30)
 *
 * Yii เดิม: report/AttendPrintBack, ClosedListSchedule, CoursePassAll (typeReport=newReportPassCourse),
 * NotLearn / NotComplete (type=courseScheduleClose)
 */
class ClosedScheduleController extends BaseReportController
{
    private const FIELDS = [F::COURSE, F::SCHEDULE];

    private const ASCII = 'report-closed-schedules';

    public function __construct(
        ReportScope $scope,
        ReportOptions $options,
        LearnerQuery $learners,
        ReportExporter $exporter,
        private ClosedSchedules $report,
    ) {
        parent::__construct($scope, $options, $learners, $exporter);
    }

    public function index(Request $request): View
    {
        $f = $this->filters($request);
        $available = $this->report->available();
        if (! $available) {
            $f->warnings[] = 'log_api_missing';
        }
        $rows = $f->course && $available ? $this->report->build($f) : null;
        $t = 'admin/report.filters.';

        return view('admin.report.closed', $this->filterData($f) + [
            'report' => 'closed',
            'pageTitle' => __('admin/report.pages.closed'),
            'route' => 'admin.reports.closed',
            'exportRoute' => 'admin.reports.closed.export',
            'scheduleAllLabel' => __($t.'schedule_closed_all'),
            'noSchedulesLabel' => __($t.'no_closed_schedules'),
            'scheduleHint' => __($t.'schedule_hint_closed'),
            'rows' => $rows,
            'pdfParts' => [],
            'linkBase' => ['back' => $f->toQuery() + ['run' => 1]],
        ]);
    }

    public function export(Request $request, string $format): Response|RedirectResponse
    {
        $f = $this->filters($request);
        if (! $f->course || ! $this->report->available()) {
            return redirect()->route('admin.reports.closed', $request->query());
        }

        $this->prepareExport();
        $rows = $this->report->build($f);
        $title = __('admin/report.pages.closed');
        $this->logExport($request, 'closed', $format, $f, null, count($rows));

        $tableData = ['rows' => $rows, 'course' => $f->course, 'options' => $this->options, 'linkBase' => []];
        $summary = $this->options->summary($f);

        return $format === 'pdf'
            ? $this->exporter->pdf($title, self::ASCII, 'admin.report._closed-table', $tableData, $summary)
            : $this->exporter->excel($title, self::ASCII, 'admin.report._closed-table', $tableData, $summary);
    }

    /** RP-30 รายชื่อของ schedule ที่ปิดแล้ว */
    public function people(Request $request): View|RedirectResponse
    {
        [$f, $list] = $this->peopleRequest($request);
        if (! $f->course || ! $f->schedule || ! $this->report->available()) {
            return redirect()->route('admin.reports.closed', $this->backQuery($request, $f->toQuery() + ['run' => 1]));
        }

        $all = $this->report->people($f->schedule, $list);
        $rows = $this->report->page($all, LearnerQuery::MODE_SCREEN, $f->perPage);
        $back = $this->backQuery($request, $f->toQuery() + ['run' => 1]);

        return view('admin.report.people', $this->peopleView($f, $list) + [
            'filters' => $f,
            'rows' => $rows,
            'pdfParts' => $this->pdfParts($rows->total()),
            'exportRoute' => 'admin.reports.closed.people.export',
            'exportQuery' => $f->toQuery() + ['list' => $list, 'run' => 1],
            'pagerQuery' => $f->toQuery() + ['list' => $list, 'back' => $back],
            'backUrl' => route('admin.reports.closed', $back),
            'perPageOptions' => (array) config('report.per_page_options', [25]),
        ]);
    }

    public function exportPeople(Request $request, string $format): Response|RedirectResponse
    {
        [$f, $list] = $this->peopleRequest($request);
        if (! $f->course || ! $f->schedule || ! $this->report->available()) {
            return redirect()->route('admin.reports.closed', $f->toQuery() + ['run' => 1]);
        }

        $this->prepareExport();
        $mode = $format === 'pdf' ? LearnerQuery::MODE_PDF : LearnerQuery::MODE_EXCEL;
        $part = $mode === LearnerQuery::MODE_PDF ? $this->requestedPart($request) : null;
        $all = $this->report->people($f->schedule, $list);
        $rows = $this->report->page($all, $mode, $f->perPage, $part);
        $partLabel = $mode === LearnerQuery::MODE_PDF ? $this->partLabel($all->count(), $part) : null;

        $view = $this->peopleView($f, $list);
        $this->logExport($request, 'closed-people:'.$list, $format, $f, $part, $rows->count());
        $tableData = [
            'rows' => $rows,
            'list' => $list,
            'options' => $this->options,
            'firstNumber' => $this->learners->firstNumber($rows, $mode, $part),
        ];

        return $mode === LearnerQuery::MODE_PDF
            ? $this->exporter->pdf($view['heading'], 'report-closed-'.$list, $view['tablePartial'], $tableData, $view['context'], $partLabel)
            : $this->exporter->excel($view['heading'], 'report-closed-'.$list, $view['tablePartial'], $tableData, $view['context']);
    }

    private function filters(Request $request): F
    {
        return F::fromRequest($request, $this->options, self::FIELDS, scheduleState: ReportOptions::SCHEDULES_CLOSED);
    }

    /** @return array{0: F, 1: string} */
    private function peopleRequest(Request $request): array
    {
        $list = (string) $request->query('list', '');
        abort_unless(in_array($list, ClosedSchedules::LISTS, true), 404);

        return [$this->filters($request), $list];
    }

    private function peopleView(F $f, string $list): array
    {
        $t = 'admin/report.people.';
        $heading = $list === ClosedSchedules::PASSED ? __($t.'sheet.title') : __('admin/report.closed.lists.'.$list);
        $context = [
            ['label' => __('admin/report.filters.course'), 'value' => (string) $f->course->course_title],
            ['label' => __('admin/report.filters.schedule'), 'value' => $this->options->scheduleLabel($f->schedule)],
            ['label' => __($t.'population'), 'value' => __('admin/report.closed.source')],
        ];

        return [
            'report' => 'closed-people',
            'pageTitle' => $heading,
            'heading' => $heading,
            'context' => $context,
            'summary' => [],
            'list' => $list,
            'course' => $f->course,
            'lesson' => null,
            'details' => [],
            'options' => $this->options,
            'tablePartial' => 'admin.report._closed-people-table',
        ];
    }
}
