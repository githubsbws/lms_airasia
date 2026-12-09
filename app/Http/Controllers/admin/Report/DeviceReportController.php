<?php

namespace App\Http\Controllers\admin\Report;

use App\Http\Controllers\Controller;
use App\Services\Report\DeviceReport;
use Illuminate\Contracts\View\View;

/**
 * รายงานการเข้าใช้งานผ่านอุปกรณ์ต่าง ๆ (RP-11) — Yii เดิม: report/ByPlatform
 */
class DeviceReportController extends Controller
{
    public function __invoke(DeviceReport $report): View
    {
        return view('admin.report.devices', $report->build() + [
            'report' => 'devices',
            'pageTitle' => __('admin/report.pages.devices'),
        ]);
    }
}
