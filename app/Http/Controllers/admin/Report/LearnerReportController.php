<?php

namespace App\Http\Controllers\admin\Report;

use App\Services\Report\LearnerQuery;
use App\Services\Report\LearnerReport;
use App\Services\Report\ReportExporter;
use App\Services\Report\ReportFilters as F;
use App\Services\Report\ReportOptions;
use App\Services\Report\ReportScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * รายงานผู้เรียน 3 แบบ (RP-03 … RP-07) + Export
 *
 * Yii เดิม: report/ByCourse (+ genExcelByCourse, genPdfByCourse),
 *           report/ByLesson (+ genExcelByLesson, genPdfByLesson),
 *           report/ByUser   (+ genExcelByUser,   genPdfByUser)
 */
class LearnerReportController extends BaseReportController
{
    private const REPORTS = [
        'by-course' => [
            'method' => 'byCourse',
            'fields' => [F::COURSE, F::SCHEDULE, F::LEARNERS, F::SEARCH, F::TYPE_USER, F::ORG, F::DATES],
            'lessons_in_course' => false,
            'ascii' => 'report-learners-by-course',
        ],
        'by-lesson' => [
            'method' => 'byLesson',
            'fields' => [F::LESSONS, F::LEARNERS, F::SEARCH, F::TYPE_USER, F::ORG, F::DATES],
            'lessons_in_course' => false,
            'ascii' => 'report-learners-by-lesson',
        ],
        'by-user' => [
            'method' => 'byUser',
            'fields' => [F::COURSE, F::SCHEDULE, F::LESSONS, F::LEARNERS, F::SEARCH, F::TYPE_USER, F::ORG, F::DATES],
            'lessons_in_course' => true,
            'ascii' => 'report-learners-by-user',
        ],
    ];

    public function __construct(
        ReportScope $scope,
        ReportOptions $options,
        LearnerQuery $learners,
        ReportExporter $exporter,
        private LearnerReport $report,
    ) {
        parent::__construct($scope, $options, $learners, $exporter);
    }

    /** RP-03 รายงานผู้เรียนตามรายหลักสูตร */
    public function byCourse(Request $request): View
    {
        return $this->page($request, 'by-course');
    }

    /** RP-05 รายงานผู้เรียนตามหัวข้อวิชา */
    public function byLesson(Request $request): View
    {
        return $this->page($request, 'by-lesson');
    }

    /** RP-06 รายงานผู้เรียนรายบุคคล */
    public function byUser(Request $request): View
    {
        return $this->page($request, 'by-user');
    }

    public function exportByCourse(Request $request, string $format): Response
    {
        return $this->export($request, 'by-course', $format);
    }

    public function exportByLesson(Request $request, string $format): Response
    {
        return $this->export($request, 'by-lesson', $format);
    }

    public function exportByUser(Request $request, string $format): Response
    {
        return $this->export($request, 'by-user', $format);
    }

    private function page(Request $request, string $report): View
    {
        $f = $this->filters($request, $report);
        $matrix = $this->ready($request, $report, $f)
            ? $this->report->{self::REPORTS[$report]['method']}($f, LearnerQuery::MODE_SCREEN)
            : null;

        return view('admin.report.learners', $this->filterData($f, self::REPORTS[$report]['lessons_in_course']) + [
            'report' => $report,
            'pageTitle' => __("admin/report.pages.$report"),
            'route' => "admin.reports.$report",
            'exportRoute' => "admin.reports.$report.export",
            'matrix' => $matrix,
            'pdfParts' => $matrix ? $this->pdfParts($matrix->total()) : [],
        ]);
    }

    private function export(Request $request, string $report, string $format): Response|RedirectResponse
    {
        $f = $this->filters($request, $report);
        if (! $this->ready($request, $report, $f)) {
            return redirect()->route("admin.reports.$report", $request->query());
        }

        $this->prepareExport();
        $mode = $format === 'pdf' ? LearnerQuery::MODE_PDF : LearnerQuery::MODE_EXCEL;
        $part = $mode === LearnerQuery::MODE_PDF ? $this->requestedPart($request) : null;
        $matrix = $this->report->{self::REPORTS[$report]['method']}($f, $mode, $part);

        $partLabel = $mode === LearnerQuery::MODE_PDF ? $this->partLabel($matrix->total(), $part) : null;

        $title = __("admin/report.pages.$report");
        $this->logExport($request, $report, $format, $f, $part, $matrix->rows->count());
        $data = ['matrix' => $matrix, 'options' => $this->options];
        $summary = $this->options->summary($f);
        $ascii = self::REPORTS[$report]['ascii'];

        return $mode === LearnerQuery::MODE_PDF
            ? $this->exporter->pdf($title, $ascii, 'admin.report._matrix-table', $data, $summary, $partLabel)
            : $this->exporter->excel($title, $ascii, 'admin.report._matrix-table', $data, $summary);
    }

    private function filters(Request $request, string $report): F
    {
        $default = match ($report) {
            // เลือกหลักสูตร = เฉพาะผู้ที่เริ่มเรียนหลักสูตรนั้น (Yii), ไม่เลือก = ผู้ใช้ทั้งหมด
            'by-course' => fn (F $f) => $f->course ? F::LEARNERS_STARTED : F::LEARNERS_ALL,
            // Yii แสดงผู้ใช้ทั้งหมด
            'by-lesson' => F::LEARNERS_ALL,
            // Yii (Excel) แสดงเฉพาะผู้ที่มีประวัติเรียนในหลักสูตร
            'by-user' => F::LEARNERS_STARTED,
        };

        return F::fromRequest($request, $this->options, self::REPORTS[$report]['fields'], self::REPORTS[$report]['lessons_in_course'], $default);
    }

    /** แสดงตารางเมื่อเลือกข้อมูลที่จำเป็นแล้ว */
    private function ready(Request $request, string $report, F $f): bool
    {
        return match ($report) {
            // ไม่บังคับเลือกหลักสูตร แต่ต้องกดค้นหาก่อน (เหมือน Yii)
            'by-course' => $request->query->has('run') || $f->course !== null,
            'by-lesson' => $f->lessons->isNotEmpty(),
            'by-user' => $f->course !== null,
        };
    }
}
