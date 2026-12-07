<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — HMIF Management</title>
    <link rel="icon" href="{{ \App\Models\Setting::url('site_favicon', asset('images/logo-placeholder.svg')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/sass/admin.scss', 'resources/js/admin.js'])
</head>
<body class="hmif-admin">
<div class="admin-shell">
    @include('partials.admin.sidebar')
    <div class="sidebar-backdrop"></div>

    <div class="admin-main">
        @include('partials.admin.topbar')

        <div class="admin-content p-3 p-lg-4 flex-grow-1">
            @hasSection('breadcrumb')
                <nav aria-label="breadcrumb" class="mb-3">
                    @yield('breadcrumb')
                </nav>
            @endif

            @yield('content')
        </div>
    </div>
</div>

@if (session('success'))
    <div data-flash="{{ session('success') }}" data-type="success" hidden></div>
@endif
@if (session('error'))
    <div data-flash="{{ session('error') }}" data-type="error" hidden></div>
@endif
@if (session('status'))
    <div data-flash="{{ session('status') }}" data-type="success" hidden></div>
@endif
@if ($errors->any())
    <div data-flash="{{ $errors->first() }}" data-type="error" hidden></div>
@endif

@stack('scripts')
</body>
</html>
