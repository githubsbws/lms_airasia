{{-- RP-12 ไฟล์ Excel (.xls แบบตาราง HTML เหมือน Yii เดิม) --}}
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta charset="utf-8">
    {{-- บล็อกนี้อยู่ใน verbatim กัน Blade อ่านแท็ก x: ของ Excel เป็น component --}}
    @verbatim<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Report</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->@endverbatim
    <style>
        body { font-family: Tahoma, sans-serif; font-size: 10pt; }
        table.report-table { border-collapse: collapse; }
        table.report-table th, table.report-table td { border: .5pt solid #999999; padding: 3px; vertical-align: middle; }
        table.report-table th { background: #e9ecef; font-weight: bold; text-align: center; }
        .text { mso-number-format: "\@"; }
        .text-center { text-align: center; }
        tr.report-category th { background: #dee2e6; }
        tr.report-course td { font-weight: bold; background: #f8f9fa; }
        .meta td { padding: 1px 6px 1px 0; }
    </style>
</head>
<body>
    <h3>{{ $title }}</h3>
    <table class="meta">
        @foreach ($summary as $item)
            <tr><td><b>{{ $item['label'] }}</b></td><td colspan="5">{{ $item['value'] }}</td></tr>
        @endforeach
        <tr><td><b>{{ __('admin/report.export.generated') }}</b></td><td colspan="5">{{ $generatedAt->format('d/m/Y H:i') }}</td></tr>
    </table>
    <br>
    @include($table, $data)
</body>
</html>
