{{-- =========================================================
| Sidebar เมนูซ้าย: ฝั่ง Admin (AdminLTE v4)
| อ่านโครงเมนูจาก config/admin_menu.php และคำแปลจาก
| lang/{locale}/admin/menuleft.php ผ่าน admin/menuleft.{key}
|
| หมายเหตุ: ยังไม่กรองตาม permission จริง (tbl_admin_group/tbl_permission)
| ตอนนี้ superuser หรือไม่ก็เห็นเมนูเหมือนกันหมดไปก่อน — จะผูก
| Gate::define('menu', ...) + @canmenu() ทีหลังตาม design.md หัวข้อ 2
|
| ถ้า route ที่ตั้งใน config ยังไม่มี (ยังไม่ได้ลงโมดูล / route cache ค้าง)
| เมนูนั้นจะลิงก์เป็น # แทนการ error ทั้งหน้า — ตอน APP_DEBUG=true จะมี
| ไอคอนเตือนสีเหลืองพร้อมชื่อ route ให้เห็น (ดู EX-15 ใน exam-functions.md)
========================================================== --}}
@php
    // route ที่ยังไม่มี → null (ไม่ error), มี → URL
    $menuUrl = fn (?string $name) => $name && \Illuminate\Support\Facades\Route::has($name) ? route($name) : null;
    $menuMissing = fn (?string $name) => $name && ! \Illuminate\Support\Facades\Route::has($name);
@endphp
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">

    <div class="sidebar-brand">
        <a href="{{ route('admin.home') }}" class="brand-link">
            <img
                src="{{ asset('frontend/images/logo.png') }}"
                alt="{{ config('app.name', 'ETS') }}"
                class="brand-image opacity-75 shadow"
                style="max-height: 33px;">
            <span class="brand-text fw-light">{{ config('app.name', 'ETS') }} Admin</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">

                @foreach (config('admin_menu', []) as $item)

                    @continue(! empty($item['id']) && ! \App\Helpers\PermissionHelper::canMenu($item['id']))

                    @php
                        $hasChildren = ! empty($item['children']);
                        // เมนูย่อยตัวไหนตรงกับหน้าปัจจุบัน → กางเมนูแม่ค้างไว้ (menu-open)
                        $hasActiveChild = $hasChildren && collect($item['children'])->contains(
                            fn ($child) => ! empty($child['route']) && request()->routeIs($child['active'] ?? $child['route'])
                        );
                        $label = __('admin/menuleft.'.$item['key']);
                        $isActive = $hasActiveChild || (! empty($item['route']) && request()->routeIs($item['active'] ?? $item['route']));
                        $href = $menuUrl($item['route'] ?? null) ?? '#';
                        $missing = $menuMissing($item['route'] ?? null);
                    @endphp

                    <li class="nav-item {{ $hasActiveChild ? 'menu-open' : '' }}">

                        <a href="{{ $href }}" class="nav-link {{ $isActive ? 'active' : '' }}">
                            <i class="nav-icon {{ $item['icon'] ?? 'bi-dot' }}"></i>
                            <p>
                                <span class="menu-label-text">
                                    @if (! empty($item['badge']))
                                        <span class="menu-step-badge">{{ $item['badge'] }}</span>
                                    @endif
                                    {{ $label }}
                                    @if ($missing && config('app.debug'))
                                        <i class="bi bi-exclamation-triangle-fill text-warning" title="Route [{{ $item['route'] }}] not defined"></i>
                                    @endif
                                </span>
                                @if ($hasChildren)
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                @endif
                            </p>
                        </a>

                        @if ($hasChildren)
                            <ul class="nav nav-treeview">
                                @foreach ($item['children'] as $child)
                                    @php
                                        $childLabel = __('admin/menuleft.'.$child['key']);
                                        $childActive = ! empty($child['route']) && request()->routeIs($child['active'] ?? $child['route']);
                                        $childHref = $menuUrl($child['route'] ?? null) ?? '#';
                                        $childMissing = $menuMissing($child['route'] ?? null);
                                    @endphp
                                    <li class="nav-item">
                                        <a href="{{ $childHref }}" class="nav-link {{ $childActive ? 'active' : '' }}">
                                            <p>
                                                {{ $childLabel }}
                                                @if ($childMissing && config('app.debug'))
                                                    <i class="bi bi-exclamation-triangle-fill text-warning" title="Route [{{ $child['route'] }}] not defined"></i>
                                                @endif
                                            </p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                    </li>

                @endforeach

            </ul>
        </nav>
    </div>

</aside>