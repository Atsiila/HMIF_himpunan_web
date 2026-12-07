<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — HMIF Management</title>
    <link rel="icon" href="{{ \App\Models\Setting::url('site_favicon', asset('images/logo-placeholder.svg')) }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/sass/admin.scss', 'resources/js/admin.js'])
</head>
<body>
@yield('content')
</body>
</html>
