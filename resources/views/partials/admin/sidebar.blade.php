@php
    $user = auth()->user();
    $menu = [
        ['section' => 'Utama'],
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2-fill', 'permission' => 'dashboard.view'],
        ['route' => 'admin.announcements.index', 'label' => 'Pengumuman', 'icon' => 'bi-megaphone-fill', 'permission' => 'announcements.view'],

        ['section' => 'Organisasi'],
        ['route' => 'admin.members.index', 'label' => 'Anggota', 'icon' => 'bi-people-fill', 'permission' => 'members.view'],
        ['route' => 'admin.departments.index', 'label' => 'Divisi', 'icon' => 'bi-diagram-3-fill', 'permission' => 'departments.view'],
        ['route' => 'admin.management.index', 'label' => 'Kepengurusan', 'icon' => 'bi-briefcase-fill', 'permission' => 'management.view'],
        ['route' => 'admin.periods.index', 'label' => 'Periode', 'icon' => 'bi-calendar-range', 'permission' => 'management.view'],

        ['section' => 'Kerja & Kegiatan'],
        ['route' => 'admin.programs.index', 'label' => 'Program Kerja', 'icon' => 'bi-list-check', 'permission' => 'programs.view'],
        ['route' => 'admin.tasks.index', 'label' => 'Papan Tugas', 'icon' => 'bi-kanban-fill', 'permission' => 'tasks.view'],
        ['route' => 'admin.events.index', 'label' => 'Kegiatan', 'icon' => 'bi-calendar-event-fill', 'permission' => 'events.view'],
        ['route' => 'admin.meetings.index', 'label' => 'Rapat', 'icon' => 'bi-people', 'permission' => 'meetings.view'],

        ['section' => 'Administrasi'],
        ['route' => 'admin.letters.index', 'label' => 'Surat Menyurat', 'icon' => 'bi-envelope-paper-fill', 'permission' => 'letters.view'],
        ['route' => 'admin.documents.index', 'label' => 'Dokumen Arsip', 'icon' => 'bi-folder2-open', 'permission' => 'letters.view'],
        ['route' => 'admin.finance.index', 'label' => 'Keuangan', 'icon' => 'bi-wallet2', 'permission' => 'finance.view'],
        ['route' => 'admin.inventory.items', 'label' => 'Inventaris', 'icon' => 'bi-box-seam-fill', 'permission' => 'inventory.view'],
        ['route' => 'admin.aspirations.index', 'label' => 'Aspirasi', 'icon' => 'bi-chat-quote-fill', 'permission' => 'aspirations.view'],

        ['section' => 'Konten Website'],
        ['route' => 'admin.articles.index', 'label' => 'Berita & Artikel', 'icon' => 'bi-newspaper', 'permission' => 'content.view'],
        ['route' => 'admin.gallery.index', 'label' => 'Galeri', 'icon' => 'bi-images', 'permission' => 'content.view'],
        ['route' => 'admin.achievements.index', 'label' => 'Prestasi', 'icon' => 'bi-trophy-fill', 'permission' => 'content.view'],
        ['route' => 'admin.partnerships.index', 'label' => 'Kerja Sama', 'icon' => 'bi-buildings-fill', 'permission' => 'content.view'],
        ['route' => 'admin.contacts.index', 'label' => 'Pesan Masuk', 'icon' => 'bi-inbox-fill', 'permission' => 'content.contact'],

        ['section' => 'Sistem'],
        ['route' => 'admin.reports.index', 'label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph-fill', 'permission' => 'reports.view'],
        ['route' => 'admin.users.index', 'label' => 'Pengguna', 'icon' => 'bi-person-badge-fill', 'permission' => 'users.manage'],
        ['route' => 'admin.roles.index', 'label' => 'Role & Hak Akses', 'icon' => 'bi-shield-lock-fill', 'permission' => 'users.manage'],
        ['route' => 'admin.settings.index', 'label' => 'Pengaturan', 'icon' => 'bi-gear-fill', 'permission' => 'settings.manage'],
        ['route' => 'admin.logs.index', 'label' => 'Audit Log', 'icon' => 'bi-clock-history', 'permission' => 'logs.view'],
    ];
    // Judul bagian tidak boleh muncul kalau seluruh isinya tersembunyi untuk role ini.
    $groups = [];
    $section = null;
    foreach ($menu as $item) {
        if (isset($item['section'])) {
            $section = $item['section'];
            $groups[$section] = [];
            continue;
        }
        if ($section !== null && $user->hasPermission($item['permission'])) {
            $groups[$section][] = $item;
        }
    }
    $groups = array_filter($groups);
@endphp

<aside class="admin-sidebar" id="adminSidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand text-decoration-none">
        <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="" width="34" height="34">
        <span class="d-flex flex-column lh-sm">
            <span>{{ $site['site_short_name'] ?? 'HMIF' }}</span>
            <small style="font-size:.62rem;letter-spacing:.14em;opacity:.6;">MANAGEMENT</small>
        </span>
    </a>

    <nav class="pb-4">
        @foreach ($groups as $section => $items)
            <div class="nav-section">{{ $section }}</div>
            @foreach ($items as $item)
                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
