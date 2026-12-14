{{-- ปุ่ม ดู / แก้ไข / ลบ ของแต่ละแถว (MB-09, MB-10, MB-11) --}}
<div class="member-actions">
    <a href="{{ route('admin.members.show', $row->id) }}" class="btn btn-sm btn-outline-primary"
       title="{{ __('admin/member.buttons.view') }}" aria-label="{{ __('admin/member.buttons.view') }}"><i class="bi bi-eye"></i></a>
    <a href="{{ route('admin.members.edit', $row->id) }}" class="btn btn-sm btn-outline-warning"
       title="{{ __('admin/member.buttons.edit') }}" aria-label="{{ __('admin/member.buttons.edit') }}"><i class="bi bi-pencil"></i></a>
    @if ((int) auth()->id() !== (int) $row->id)
        <form method="POST" action="{{ route('admin.members.destroy', $row->id) }}"
              data-confirm="{{ __('admin/member.confirm.delete', ['name' => $name]) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger"
                    title="{{ __('admin/member.buttons.delete') }}" aria-label="{{ __('admin/member.buttons.delete') }}"><i class="bi bi-x-lg"></i></button>
        </form>
    @endif
</div>
