<?php

namespace App\Http\Controllers\admin\Member;

use App\Http\Controllers\Controller;
use App\Services\Member\MemberFilters;
use App\Services\Member\MemberQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * ตารางรายชื่อ 3 หน้า + Export
 *
 * MB-01 อนุมัติสมาชิก        ← Yii user/admin/approve (searchapprove)
 * MB-05 สมาชิกทั่วไป          ← Yii user/admin/general (supper_user_status = true)
 * MB-06 ผู้ดูแลระบบ           ← Yii user/admin/admin   (search() ไม่ตั้ง supper_user_status = superuser 1)
 * MB-08 Export Excel          ← Yii user/admin/Export_excel
 */
class MemberListController extends Controller
{
    public function __construct(private readonly MemberQuery $members) {}

    public function pending(Request $request): View
    {
        return $this->page($request, MemberQuery::PENDING);
    }

    public function general(Request $request): View
    {
        return $this->page($request, MemberQuery::GENERAL);
    }

    public function admins(Request $request): View
    {
        return $this->page($request, MemberQuery::ADMINS);
    }

    private function page(Request $request, string $list): View
    {
        $filters = MemberFilters::fromRequest($request);

        return view('admin.member.index', [
            'list' => $list,
            'filters' => $filters,
            'rows' => $this->members->paginate($this->members->list($list, $filters), $filters->perPage),
            'tracksOnline' => $this->members->tracksOnline(),
            'members' => $this->members,
        ]);
    }

    /** MB-08 — ทุกแถวตามตัวกรองปัจจุบัน; ไฟล์ .xls (ตาราง HTML) แบบชุด Report */
    public function export(Request $request, string $list): Response
    {
        abort_unless(in_array($list, [MemberQuery::GENERAL, MemberQuery::ADMINS], true), 404);

        $filters = MemberFilters::fromRequest($request);
        $rows = $this->members->list($list, $filters)->get();

        Log::info('admin.member.export', [
            'admin_id' => $request->user()?->getAuthIdentifier(),
            'list' => $list,
            'filters' => $filters->toQuery(),
            'rows' => $rows->count(),
        ]);

        $html = view('admin.member.export.excel', [
            'list' => $list,
            'filters' => $filters,
            'rows' => $rows,
            'tracksOnline' => $this->members->tracksOnline(),
            'members' => $this->members,
        ])->render();

        $filename = 'members-'.$list.'-'.now()->format('Ymd-His').'.xls';

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
