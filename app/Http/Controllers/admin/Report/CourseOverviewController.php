<?php

namespace App\Http\Controllers\admin\Report;

use App\Models\CourseOnline;
use App\Models\Lesson;
use App\Services\Report\CourseOverview;
use App\Services\Report\CourseOverviewPeople;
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
 * รายงานภาพรวมของหลักสูตร — Schedule ที่กำลังเปิด (RP-21 … RP-27)
 *
 * Yii เดิม: report/AttendPrint, genPdfAttendPrint, OpenListSchedule และหน้ารายชื่อเมื่อกดตัวเลข
 * (RegisterCourse, RegisterCourseTms, CourseLearning, CoursePass, CoursePassAll, UserCourse,
 *  NotLearn, NotComplete, TestScore, TestCourseScore + genPdf… ของแต่ละหน้า)
 */
class CourseOverviewController extends BaseReportController
{
    private const FIELDS = [F::COURSE, F::SCHEDULE, F::COURSE_TYPE];

    private const PEOPLE_FIELDS = [F::COURSE, F::SCHEDULE];

    private const ASCII = 'report-course-overview';

    public function __construct(
        ReportScope $scope,
        ReportOptions $options,
        LearnerQuery $learners,
        ReportExporter $exporter,
        private CourseOverview $report,
        private CourseOverviewPeople $people,
    ) {
        parent::__construct($scope, $options, $learners, $exporter);
    }

    // ---------------------------------------------------------------- RP-21 ตารางภาพรวม

    public function index(Request $request): View
    {
        $f = $this->filters($request, self::FIELDS);
        $data = $this->ready($request, $f) ? $this->report->build($f) : null;

        return view('admin.report.overview', $this->filterData($f) + $this->formLabels() + [
            'report' => 'overview',
            'pageTitle' => __('admin/report.pages.overview'),
            'route' => 'admin.reports.overview',
            'exportRoute' => 'admin.reports.overview.export',
            'data' => $data,
            'pdfParts' => [],
            'linkBase' => $this->linkBase($f),
        ]);
    }

    /** RP-27 Export ตารางภาพรวม (แสดงบทเรียนทุกแถว) */
    public function export(Request $request, string $format): Response|RedirectResponse
    {
        $f = $this->filters($request, self::FIELDS);
        if (! $this->ready($request, $f)) {
            return redirect()->route('admin.reports.overview', $request->query());
        }

        $this->prepareExport();
        $data = $this->report->build($f);
        $title = __('admin/report.pages.overview');
        $this->logExport($request, 'overview', $format, $f, null, $data['courses']);

        $tableData = ['data' => $data, 'options' => $this->options, 'linkBase' => []];
        $summary = $this->options->summary($f);

        return $format === 'pdf'
            ? $this->exporter->pdf($title, self::ASCII, 'admin.report._overview-table', $tableData, $summary)
            : $this->exporter->excel($title, self::ASCII, 'admin.report._overview-table', $tableData, $summary);
    }

    // ---------------------------------------------------------------- RP-25 รายชื่อเมื่อกดตัวเลข

    public function people(Request $request): View|RedirectResponse
    {
        [$f, $lesson, $list] = $this->peopleRequest($request);
        if (! $f->course) {
            return redirect()->route('admin.reports.overview', $this->backQuery($request, ['run' => 1]));
        }

        $rows = $this->people->rows($f, $f->course, $lesson, $list, LearnerQuery::MODE_SCREEN);
        $query = $this->peopleQuery($f, $lesson, $list);
        $back = $this->backQuery($request, $this->defaultBack($f));

        return view('admin.report.people', $this->peopleView($f, $f->course, $lesson, $list) + [
            'filters' => $f,
            'rows' => $rows,
            'details' => $this->people->details($rows, $f, $f->course, $lesson, $list),
            'pdfParts' => $this->pdfParts($rows->total()),
            'exportRoute' => 'admin.reports.overview.people.export',
            'exportQuery' => $query + ['run' => 1],
            'pagerQuery' => $query + ['back' => $back],
            'backUrl' => route('admin.reports.overview', $back),
            'perPageOptions' => (array) config('report.per_page_options', [25]),
        ]);
    }

    /** RP-27 Export รายชื่อ */
    public function exportPeople(Request $request, string $format): Response|RedirectResponse
    {
        [$f, $lesson, $list] = $this->peopleRequest($request);
        if (! $f->course) {
            return redirect()->route('admin.reports.overview', ['run' => 1]);
        }

        $this->prepareExport();
        $mode = $format === 'pdf' ? LearnerQuery::MODE_PDF : LearnerQuery::MODE_EXCEL;
        $part = $mode === LearnerQuery::MODE_PDF ? $this->requestedPart($request) : null;
        $rows = $this->people->rows($f, $f->course, $lesson, $list, $mode, $part);
        $partLabel = $mode === LearnerQuery::MODE_PDF ? $this->partLabel($rows->total(), $part) : null;

        $view = $this->peopleView($f, $f->course, $lesson, $list);
        $this->logExport($request, 'overview-people:'.$list, $format, $f, $part, $rows->count());

        $tableData = [
            'rows' => $rows,
            'details' => $this->people->details($rows, $f, $f->course, $lesson, $list),
            'list' => $list,
            'lesson' => $lesson,
            'options' => $this->options,
            'firstNumber' => $this->learners->firstNumber($rows, $mode, $part),
        ];
        $summary = array_merge($view['context'], $this->options->summary($f));

        return $mode === LearnerQuery::MODE_PDF
            ? $this->exporter->pdf($view['heading'], 'report-people-'.$list, 'admin.report._people-table', $tableData, $summary, $partLabel)
            : $this->exporter->excel($view['heading'], 'report-people-'.$list, 'admin.report._people-table', $tableData, $summary);
    }

    // ---------------------------------------------------------------- ส่วนช่วย

    private function filters(Request $request, array $fields): F
    {
        return F::fromRequest($request, $this->options, $fields, scheduleState: ReportOptions::SCHEDULES_OPEN);
    }

    /** แสดงผลเมื่อกดค้นหาแล้ว (run=1) หรือเลือกหลักสูตรแล้ว */
    private function ready(Request $request, F $f): bool
    {
        return $request->has('run') || $f->course !== null;
    }

    /** ข้อความในฟอร์มค้นหาที่ต่างจากรายงานอื่น */
    private function formLabels(): array
    {
        $t = 'admin/report.filters.';

        return [
            'courseRequired' => false,
            'scheduleAllLabel' => __($t.'schedule_open_all'),
            'noSchedulesLabel' => __($t.'no_open_schedules'),
            'scheduleHint' => __($t.'schedule_hint_open'),
        ];
    }

    /** ส่วนกลางของลิงก์ตัวเลข → หน้ารายชื่อ (ตัวกรองเดียวกัน + ลิงก์กลับมาหน้านี้) */
    private function linkBase(F $f): array
    {
        $query = $f->toQuery();
        unset($query['course_id'], $query['course_type'], $query['per_page']);

        return $query + ['back' => $this->defaultBack($f)];
    }

    private function defaultBack(F $f): array
    {
        return $f->toQuery() + ['run' => 1];
    }

    /** @return array{0: F, 1: ?Lesson, 2: string} */
    private function peopleRequest(Request $request): array
    {
        $list = (string) $request->query('list', '');
        abort_unless(in_array($list, CourseOverviewPeople::LISTS, true), 404);

        $f = $this->filters($request, self::PEOPLE_FIELDS);
        $lesson = null;
        if ($f->course && $request->filled('lesson')) {
            $id = F::positiveInt($request->query('lesson'));
            $lesson = $id ? $this->scope->lessonsOf($f->course)->whereKey($id)->first() : null;
            abort_unless($lesson, 404);
        }

        return [$f, $lesson, $list];
    }

    private function peopleQuery(F $f, ?Lesson $lesson, string $list): array
    {
        return array_filter($f->toQuery() + ['lesson' => $lesson?->id, 'list' => $list], fn ($v) => $v !== null);
    }

    /** หัวข้อ + บรรทัดรายละเอียดของหน้ารายชื่อ */
    private function peopleView(F $f, CourseOnline $course, ?Lesson $lesson, string $list): array
    {
        $t = 'admin/report.people.';
        $heading = $list === CourseOverviewPeople::PASSED && ! $lesson
            ? __($t.'sheet.title')
            : __($t.'lists.'.$list.($lesson ? '_lesson' : ''));

        $context = [['label' => __('admin/report.filters.course'), 'value' => (string) $course->course_title]];
        if ($lesson) {
            $context[] = ['label' => __($t.'lesson'), 'value' => (string) $lesson->title];
        }
        $context[] = ['label' => __($t.'population'), 'value' => __('admin/report.overview.source.'.$this->report->source($course, $f))];

        return [
            'report' => 'overview-people',
            'pageTitle' => $heading,
            'heading' => $heading,
            'context' => $context,
            'summary' => array_values(array_filter(
                $this->options->summary($f),
                fn ($item) => $item['label'] !== __('admin/report.filters.course'),
            )),
            'list' => $list,
            'course' => $course,
            'lesson' => $lesson,
            'options' => $this->options,
            'tablePartial' => 'admin.report._people-table',
        ];
    }
}
