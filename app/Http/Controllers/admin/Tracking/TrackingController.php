<?php

namespace App\Http\Controllers\admin\Tracking;

use App\Http\Controllers\Controller;
use App\Services\Tracking\TrackingFilters;
use App\Services\Tracking\TrackingRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * ระบบติดตามผู้เรียน — ดู TRACKING-FUNCTIONS.md (TR-01…TR-13)
 * อ่านอย่างเดียว ไม่มีการเขียนข้อมูล
 */
class TrackingController extends Controller
{
    public function __construct(private readonly TrackingRepository $repository) {}

    /** TR-01, TR-03 หน้ารายการ: ค้นหา + จำนวนแถว + ตาราง ผู้เรียน × หลักสูตร */
    public function index(Request $request): View
    {
        $filters = TrackingFilters::fromArray($request->query(), (array) config('tracking'));
        $rows = $this->repository->paginate($filters, $request->url());

        return view('admin.tracking.index', [
            'filters' => $filters,
            'rows' => $rows,
            'perPageOptions' => array_map('intval', (array) config('tracking.per_page_options', [10, 20, 50, 100])),
            'tmsCategory' => $this->repository->schema()->tmsCategory(),
            'warnings' => $this->repository->schema()->warnings(),
        ]);
    }

    /**
     * TR-04…TR-08 รายละเอียด: เปิดจากปุ่มในตาราง (fetch) = ส่งเฉพาะเนื้อหาหน้าต่าง,
     * เปิดตรง ๆ / แท็บใหม่ = หน้าเต็มพร้อม layout
     */
    public function show(Request $request, string $userId, string $courseId): Response
    {
        $detail = $this->repository->detail((int) $userId, (int) $courseId);

        abort_if($detail === null, 404);

        $partial = $request->ajax() || $request->query('partial') === '1';
        // ปุ่ม "กลับไปหน้ารายการ" คืนคำค้น / จำนวนแถว / หน้าเดิม (รับเฉพาะ 3 ช่องนี้)
        $back = TrackingFilters::fromArray((array) $request->query('back', []), (array) config('tracking'))->toQuery(withPage: true);

        return response()
            ->view($partial ? 'admin.tracking._detail' : 'admin.tracking.show', [
                'detail' => $detail,
                'back' => $back,
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
