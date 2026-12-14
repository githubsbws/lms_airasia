<?php

namespace App\Http\Controllers\admin\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Member\MemberStoreRequest;
use App\Http\Requests\admin\Member\MemberUpdateRequest;
use App\Services\Member\LdapDirectory;
use App\Services\Member\MemberFormat;
use App\Services\Member\MemberOptions;
use App\Services\Member\MemberQuery;
use App\Services\Member\MemberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * สมาชิกรายคน
 *
 * MB-02 อนุมัติ              ← Yii user/admin/active (POST id)
 * MB-03 / MB-04 เพิ่มสมาชิก   ← Yii user/admin/create
 * MB-09 รายละเอียด           ← Yii user/admin/view
 * MB-10 แก้ไข                ← Yii user/admin/update
 * MB-11 ลบ                   ← Yii user/admin/delete
 */
class MemberController extends Controller
{
    public function __construct(
        private readonly MemberQuery $members,
        private readonly MemberOptions $options,
        private readonly MemberService $service,
        private readonly LdapDirectory $directory,
    ) {}

    public function create(): View
    {
        return view('admin.member.create', $this->formData(null));
    }

    public function store(MemberStoreRequest $request): RedirectResponse
    {
        $result = $this->service->create($request->validated());

        $this->log('create', $request, $result['id'], ['email' => $request->validated('email'), 'directory' => $result['directory']]);

        return $this->withDirectoryNote(
            redirect()->route('admin.members.show', $result['id'])->with('success', __('admin/member.messages.created')),
            $result['directory']
        );
    }

    public function show(int $member): View
    {
        $row = $this->findOrFail($member);

        return view('admin.member.show', [
            'member' => $row,
            'list' => $this->listOf($row),
            'labels' => [
                'title' => $this->options->label('title', $row->title_id ?? null),
                'division' => $this->options->label('division', $row->division_id ?? null),
                'department' => $this->options->label('department', $row->department_id ?? null),
                'station' => $this->options->label('station', $row->station_id ?? null),
            ],
            'online' => $this->members->tracksOnline() ? $this->members->isOnline($row) : null,
            'isSelf' => $this->isSelf($row),
        ]);
    }

    public function edit(int $member): View
    {
        return view('admin.member.edit', $this->formData($this->findOrFail($member)));
    }

    public function update(MemberUpdateRequest $request, int $member): RedirectResponse
    {
        $row = $this->findOrFail($member);
        $data = $request->validated();
        $result = $this->service->update($row, $data);

        $this->log('update', $request, $row->id, [
            'email' => $data['email'],
            'status' => (int) $data['status'],
            'superuser' => (int) $data['superuser'],
            'password_changed' => filled($data['new_password'] ?? null),
            'directory' => $result['directory'],
        ]);

        return $this->withDirectoryNote(
            redirect()->route('admin.members.show', $row->id)->with('success', __('admin/member.messages.updated')),
            $result['directory']
        );
    }

    public function destroy(Request $request, int $member): RedirectResponse
    {
        $row = $this->findOrFail($member);

        if ($this->isSelf($row)) {
            return back()->with('error', __('admin/member.messages.self_delete'));
        }

        $list = $this->listOf($row);

        if (! $this->service->delete($row->id)) {
            return back()->with('error', __('admin/member.messages.delete_unsupported'));
        }

        $this->log('delete', $request, $row->id, ['email' => $row->email]);

        return redirect()
            ->route($this->listRoute($list))
            ->with('success', __('admin/member.messages.deleted', ['name' => MemberFormat::fullName($row)]));
    }

    public function approve(Request $request, int $member): RedirectResponse
    {
        $row = $this->findOrFail($member);

        if (! $this->service->approve($row->id)) {
            return back()->with('warning', __('admin/member.messages.already_active'));
        }

        $sent = $this->service->sendApprovedMail($row);

        $this->log('approve', $request, $row->id, ['email' => $row->email, 'mail_sent' => $sent]);

        $redirect = back()->with('success', __('admin/member.messages.approved', ['name' => MemberFormat::fullName($row)]));

        return config('member.mail.enabled', true) && ! $sent
            ? $redirect->with('warning', __('admin/member.messages.mail_failed'))
            : $redirect;
    }

    /** พบอีเมลใน AD = ใช้อีเมล / หน่วยงานจาก AD แทนค่าในฟอร์ม → แจ้งให้รู้ */
    private function withDirectoryNote(RedirectResponse $redirect, bool $directory): RedirectResponse
    {
        return $directory ? $redirect->with('info', __('admin/member.messages.directory_used')) : $redirect;
    }

    /** @return array<string, mixed> */
    private function formData(?object $member): array
    {
        $options = [];
        foreach (MemberOptions::LOOKUPS as $kind) {
            $field = $kind === 'title' ? 'title_id' : $kind.'_id';
            $options[$kind] = $this->options->available($kind)
                ? $this->options->optionsWith($kind, $member->{$field} ?? null)
                : null;   // null = ไม่มีตาราง → ซ่อนช่อง
        }

        return [
            'member' => $member,
            'list' => $member === null ? MemberQuery::GENERAL : $this->listOf($member),
            'options' => $options,
            'ldapEnabled' => $this->directory->enabled(),
            'isSelf' => $member !== null && $this->isSelf($member),
        ];
    }

    private function findOrFail(int $id): object
    {
        $row = $this->members->find($id);
        abort_if($row === null, 404);

        return $row;
    }

    /** หน้ารายชื่อที่สมาชิกคนนี้อยู่ — ใช้กับ breadcrumb / ปุ่มกลับ / หลังลบ */
    private function listOf(object $row): string
    {
        if ((int) $row->status === 0) {
            return MemberQuery::PENDING;
        }

        return (int) $row->superuser === 1 ? MemberQuery::ADMINS : MemberQuery::GENERAL;
    }

    private function listRoute(string $list): string
    {
        return match ($list) {
            MemberQuery::PENDING => 'admin.members.pending',
            MemberQuery::ADMINS => 'admin.members.admins',
            default => 'admin.members.index',
        };
    }

    private function isSelf(object $row): bool
    {
        return (int) auth()->id() === (int) $row->id;
    }

    /** MB-26 — แทน Helpers::getControllerActionId() (tbl_log_admin) แบบเดียวกับชุดก่อน */
    private function log(string $action, Request $request, int $userId, array $context = []): void
    {
        Log::info('admin.member.'.$action, ['admin_id' => $request->user()?->getAuthIdentifier(), 'user_id' => $userId] + $context);
    }
}
