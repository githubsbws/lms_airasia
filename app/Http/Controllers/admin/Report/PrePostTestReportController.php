<?php

namespace App\Http\Controllers\admin\Report;

use App\Services\Report\LearnerQuery;
use App\Services\Report\PrePostTestReport;
use App\Services\Report\ReportExporter;
use App\Services\Report\ReportFilters as F;
use App\Services\Report\ReportOptions;
use App\Services\Report\ReportScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * รายงานผลการสอบก่อนเรียนและหลังเรียน (RP-08 … RP-10) + Export
 *
 * Yii เดิม: report/BeforAndAfter (+ genExcelBeforeAndAfter, genPdfBeforeAndAfter)
 */
class PrePostTestReportController extends BaseReportController
{
    private const FIELDS = [F::COURSE, F::SCHEDULE, F::SEARCH];

    private const ASCII = 'report-pre-post-test';

    public function __construct(
        ReportScope $scope,
        ReportOptions $options,
        LearnerQuery $learners,
        ReportExporter $exporter,
        private PrePostTestReport $report,
    ) {
        parent::__construct($scope, $options, $learners, $exporter);
    }

    public function index(Request $request): View
    {
        $f = F::fromRequest($request, $this->options, self::FIELDS);
        $data = $f->course ? $this->report->build($f, LearnerQuery::MODE_SCREEN) : null;

        return view('admin.report.pre-post-test', $this->filterData($f) + [
            'report' => 'pre-post-test',
            'pageTitle' => __('admin/report.pages.pre-post-test'),
            'route' => 'admin.reports.pre-post-test',
            'exportRoute' => 'admin.reports.pre-post-test.export',
            'data' => $data,
            'pdfParts' => $data ? $this->pdfParts($data['rows']->total()) : [],
        ]);
    }

    public function export(Request $request, string $format): Response|RedirectResponse
    {
        $f = F::fromRequest($request, $this->options, self::FIELDS);
        if (! $f->course) {
            return redirect()->route('admin.reports.pre-post-test', $request->query());
        }

        $this->prepareExport();
        $mode = $format === 'pdf' ? LearnerQuery::MODE_PDF : LearnerQuery::MODE_EXCEL;
        $part = $mode === LearnerQuery::MODE_PDF ? $this->requestedPart($request) : null;
        $data = $this->report->build($f, $mode, $part);
        $partLabel = $mode === LearnerQuery::MODE_PDF ? $this->partLabel($data['rows']->total(), $part) : null;

        $title = __('admin/report.pages.pre-post-test');
        $this->logExport($request, 'pre-post-test', $format, $f, $part, $data['rows']->count());
        $tableData = ['data' => $data, 'course' => $f->course, 'options' => $this->options];
        $summary = $this->options->summary($f);

        return $mode === LearnerQuery::MODE_PDF
            ? $this->exporter->pdf($title, self::ASCII, 'admin.report._pre-post-test-table', $tableData, $summary, $partLabel)
            : $this->exporter->excel($title, self::ASCII, 'admin.report._pre-post-test-table', $tableData, $summary);
    }
}
