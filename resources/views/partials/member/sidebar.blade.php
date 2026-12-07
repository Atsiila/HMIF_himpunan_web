@php
    $user = auth()->user();
    $member = $user->member;

    $menu = [
        ['section' => 'Area Anggota'],
        ['route' => 'member.dashboard', 'label' => 'Ringkasan', 'icon' => 'bi-house-fill'],
        ['route' => 'member.organization', 'label' => 'Organisasi Saya', 'icon' => 'bi-diagram-3-fill'],
        ['route' => 'member.announcements', 'label' => 'Pengumuman', 'icon' => 'bi-megaphone-fill'],
        ['route' => 'member.events', 'label' => 'Kegiatan', 'icon' => 'bi-calendar-event-fill'],
        ['route' => 'member.tasks', 'label' => 'Tugas Saya', 'icon' => 'bi-kanban-fill'],
        ['route' => 'member.meetings', 'label' => 'Rapat', 'icon' => 'bi-people'],
        ['route' => 'member.dues', 'label' => 'Iuran Anggota', 'icon' => 'bi-wallet2'],
        ['route' => 'member.aspirations', 'label' => 'Aspirasi & Kritik', 'icon' => 'bi-chat-quote-fill'],
    ];
@endphp

<aside class="admin-sidebar" id="adminSidebar">
    <a href="{{ route('member.dashboard') }}" class="sidebar-brand text-decoration-none">
        <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="" width="34" height="34">
        <span class="d-flex flex-column lh-sm">
            <span>{{ $site['site_short_name'] ?? 'HMIF' }}</span>
            <small style="font-size:.62rem;letter-spacing:.14em;opacity:.6;">ANGGOTA</small>
        </span>
    </a>

    <nav class="pb-4">
        @foreach ($menu as $item)
            @if (isset($item['section']))
                <div class="nav-section">{{ $item['section'] }}</div>
            @else
                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['route']) || request()->routeIs(\Illuminate\Support\Str::after($item['route'], 'member.') . '.*') ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach

        @if ($user->hasPermission('dashboard.view'))
            <div class="nav-section">Pengurus</div>
            <a href="{{ route('admin.dashboard') }}" class="nav-link">
                <i class="bi bi-speedometer2"></i>
                <span>Management System</span>
            </a>
        @endif
    </nav>
</aside>
