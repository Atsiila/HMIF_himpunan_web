@php $user = auth()->user(); @endphp
<header class="admin-topbar">
    <button class="btn btn-light d-lg-none" data-sidebar-toggle aria-label="Buka menu">
        <i class="bi bi-list"></i>
    </button>

    <div class="flex-grow-1 d-none d-md-block">
        <div class="fw-bold text-dark">@yield('page_title', 'HMIF Management System')</div>
        <div class="text-muted" style="font-size:.78rem">{{ $user->role_label }} · {{ $activePeriod?->name ?? 'Belum ada periode aktif' }}</div>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2">
        <a href="{{ route('public.home') }}" target="_blank" class="btn btn-sm btn-light rounded-circle" data-bs-toggle="tooltip" title="Lihat website publik">
            <i class="bi bi-box-arrow-up-right"></i>
        </a>

        @php $unread = $user->notificationsLog()->unread()->count(); @endphp
        <div class="dropdown">
            <button class="btn btn-sm btn-light rounded-circle position-relative" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                <i class="bi bi-bell"></i>
                @if ($unread)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ min($unread, 99) }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow" style="width: 320px;">
                <div class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom">
                    <strong class="small">Notifikasi</strong>
                    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-link btn-sm p-0 text-decoration-none">Tandai semua</button></form>
                </div>
                @forelse ($user->notificationsLog()->limit(6)->get() as $notification)
                    <a class="dropdown-item small py-2" href="{{ $notification->url ?? '#' }}">
                        <i class="bi {{ $notification->icon }} text-primary me-1"></i>{{ $notification->title }}
                        <div class="text-muted ms-4" style="font-size:.72rem">{{ $notification->created_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <div class="px-3 py-4 text-center text-muted small">Belum ada notifikasi.</div>
                @endforelse
                <div class="border-top text-center py-2">
                    <a href="{{ route('notifications.index') }}" class="small text-decoration-none">Lihat semua</a>
                </div>
            </div>
        </div>

        <div class="dropdown">
            <button class="btn btn-sm btn-light d-flex align-items-center gap-2 rounded-pill ps-1 pe-2" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar-circle" style="width:30px;height:30px;font-size:.8rem;">{{ $user->initials }}</span>
                <span class="d-none d-sm-inline small fw-semibold">{{ Str::limit($user->name, 16) }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><h6 class="dropdown-header">{{ $user->email }}</h6></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
                <li><a class="dropdown-item" href="{{ route('member.dashboard') }}"><i class="bi bi-house me-2"></i>Area Anggota</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
