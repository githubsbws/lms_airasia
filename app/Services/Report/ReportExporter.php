<?php

namespace App\Services\Report;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Export Excel (RP-12) / PDF (RP-13) จากตาราง partial เดียวกับหน้าจอ
 *
 * Excel = ตาราง HTML บันทึกเป็น .xls แบบเดียวกับ Yii เดิม (ไม่ต้องติดตั้งแพ็กเกจเพิ่ม;
 * Excel อาจถามยืนยันชนิดไฟล์ตอนเปิด — กด Yes) / PDF = mPDF ที่ติดตั้งไว้ตั้งแต่ชุด CourseOnline
 */
class ReportExporter
{
    /**
     * @param  string  $table  ชื่อ view ของตาราง (เช่น admin.report._matrix-table)
     * @param  array  $data  ตัวแปรของตาราง
     * @param  list<array{label: string, value: string}>  $summary  เงื่อนไขที่เลือก
     */
    public function excel(string $title, string $asciiName, string $table, array $data, array $summary): Response
    {
        $html = view('admin.report.export.excel', [
            'title' => $title,
            'table' => $table,
            'data' => $data + ['mode' => LearnerQuery::MODE_EXCEL],
            'summary' => $summary,
            'generatedAt' => now(),
        ])->render();

        return $this->download("\xEF\xBB\xBF".$html, 'application/vnd.ms-excel; charset=UTF-8', $title, $asciiName, 'xls');
    }

    public function pdf(string $title, string $asciiName, string $table, array $data, array $summary, ?string $part = null): Response
    {
        $html = view('admin.report.export.pdf', [
            'title' => $title,
            'table' => $table,
            'data' => $data + ['mode' => LearnerQuery::MODE_PDF],
            'summary' => $summary,
            'part' => $part,
            'generatedAt' => now(),
        ])->render();

        $tempDir = (string) config('report.export.pdf_temp_dir', storage_path('app/mpdf'));
        File::ensureDirectoryExists($tempDir);

        // ตารางยาวทำให้ mPDF ชน pcre.backtrack_limit ("HTML code size is larger than pcre.backtrack_limit")
        $limit = max((int) ini_get('pcre.backtrack_limit'), strlen($html) * 2);
        ini_set('pcre.backtrack_limit', (string) $limit);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'default_font' => (string) config('report.export.pdf_font', 'garuda'),
            'default_font_size' => 9,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 10,
            'margin_bottom' => 12,
            // ตารางกว้าง (หลายหลักสูตร / หลายบทเรียน) ย่อให้พอดีหน้า
            'shrink_tables_to_fit' => 12,
        ]);
        $mpdf->SetTitle($title);
        $mpdf->setFooter('{PAGENO} / {nbpg}');
        $mpdf->WriteHTML($html);

        $suffix = $part !== null ? '-'.str_replace([' ', '–'], ['', '-'], $part) : '';

        return $this->download(
            $mpdf->Output('', Destination::STRING_RETURN),
            'application/pdf',
            $title.$suffix,
            $asciiName.$suffix,
            'pdf',
        );
    }

    private function download(string $content, string $type, string $title, string $asciiName, string $ext): Response
    {
        $stamp = now()->format('Ymd-His');
        $name = preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', $title)."-$stamp.$ext";
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '-', $asciiName)."-$stamp.$ext";

        return new Response($content, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name, $ascii),
            'Cache-Control' => 'no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
