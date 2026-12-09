<?php

namespace App\Http\Controllers\admin\Report;

use App\Http\Controllers\Controller;
use App\Services\Report\LearnerQuery;
use App\Services\Report\ReportExporter;
use App\Services\Report\ReportFilters;
use App\Services\Report\ReportOptions;
use App\Services\Report\ReportScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ส่วนกลางของหน้ารายงาน (RP-01, RP-12, RP-13, RP-17)
 */
abstract class BaseReportController extends Controller
{
    public function __construct(
        protected ReportScope $scope,
        protected ReportOptions $options,
        protected LearnerQuery $learners,
        protected ReportExporter $exporter,
    ) {}

    /** ตัวแปรของฟอร์มค้นหา (_filters.blade.php) */
    protected function filterData(ReportFilters $f, bool $lessonsInCourse = false): array
    {
        $orgFilters = [];
        if ($f->uses(ReportFilters::ORG)) {
            foreach (array_keys($this->options->orgFilters()) as $name) {
                $orgFilters[$name] = $this->options->orgOptions($name);
            }
        }

        $lessonGroups = collect();
        if ($f->uses(ReportFilters::LESSONS)) {
            $lessonGroups = $lessonsInCourse
                ? ($f->course ? $this->options->lessonGroups($f->course) : collect())
                : $this->options->lessonGroups();
        }

        return [
            'filters' => $f,
            'courses' => $f->uses(ReportFilters::COURSE) ? $this->options->courses() : collect(),
            'schedules' => $f->uses(ReportFilters::SCHEDULE) ? $this->options->schedules($f->course, $f->scheduleState) : collect(),
            'lessonGroups' => $lessonGroups,
            'lessonsInCourse' => $lessonsInCourse,
            'typeUsers' => $this->options->typeUsers(),
            'courseTypes' => $this->options->courseTypes(),
            'orgFilters' => $orgFilters,
            'options' => $this->options,
            'perPageOptions' => (array) config('report.per_page_options', [25]),
        ];
    }

    /** จำนวนไฟล์ PDF (ไฟล์ละ N คน) */
    protected function pdfParts(int $total): array
    {
        $size = $this->learners->pdfRowsPerFile();
        $parts = [];
        for ($i = 1, $n = (int) ceil($total / $size); $i <= $n; $i++) {
            $parts[$i] = ['from' => ($i - 1) * $size + 1, 'to' => min($total, $i * $size)];
        }

        return $parts;
    }

    /** ป้าย "301–600" ของไฟล์ PDF ส่วนที่ $part (ไฟล์เดียว = null); ขอส่วนที่ไม่มี = 404 */
    protected function partLabel(int $total, int $part): ?string
    {
        $parts = $this->pdfParts($total);
        abort_if($part > 1 && ! isset($parts[$part]), 404);

        return count($parts) > 1 ? $parts[$part]['from'].'–'.$parts[$part]['to'] : null;
    }

    /** ส่วน PDF ที่ขอ (?part=) — ไม่ระบุ = ส่วนที่ 1 */
    protected function requestedPart(Request $request): int
    {
        return ReportFilters::positiveInt($request->query('part')) ?? 1;
    }

    /**
     * RP-25 ตัวกรองของหน้ารายงานที่กดมา (?back[...]) — ใช้ทำลิงก์ "กลับ" เท่านั้น
     * รับเฉพาะชื่อช่องของฟอร์มรายงาน และกลายเป็น query string ของ route รายงานเอง (ไม่ redirect ไปที่อื่น)
     */
    protected function backQuery(Request $request, array $fallback): array
    {
        $back = $request->query('back');
        if (! is_array($back)) {
            return $fallback;
        }

        $allowed = array_merge(
            ['course_id', 'schedule', 'course_type', 'date_from', 'date_to', 'per_page', 'run'],
            array_keys($this->options->orgFilters()),
        );
        $clean = [];
        foreach ($allowed as $key) {
            $value = $back[$key] ?? null;
            if (is_array($value)) {
                $value = array_slice(array_values(array_filter($value, fn ($v) => is_scalar($v) && strlen((string) $v) <= 20)), 0, 500);
                if ($value) {
                    $clean[$key] = $value;
                }
            } elseif (is_scalar($value) && $value !== '' && strlen((string) $value) <= 20) {
                $clean[$key] = (string) $value;
            }
        }

        return $clean ?: $fallback;
    }

    protected function prepareExport(): void
    {
        $limit = (int) config('report.export.time_limit', 300);
        if ($limit > 0 && function_exists('set_time_limit')) {
            @set_time_limit($limit);
        }
    }

    /** RP-17 บันทึกการ export (ข้อมูลส่วนบุคคลออกนอกระบบ) */
    protected function logExport(Request $request, string $report, string $format, ReportFilters $f, ?int $part, int $rows): void
    {
        Log::info('admin.report.export', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'report' => $report,
            'format' => $format,
            'part' => $part,
            'rows' => $rows,
            'filters' => $f->toQuery(),
        ]);
    }
}
