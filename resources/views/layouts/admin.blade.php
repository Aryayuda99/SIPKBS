<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Bali Sunaran')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}?v=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-page">
    <x-admin.sidebar />
    <main class="admin-main">
        <x-admin.navbar
            :heading="trim($__env->yieldContent('heading', 'Dashboard'))"
            :description="trim($__env->yieldContent('description', 'Ringkasan kondisi keuangan Bali Sunaran'))"
            :current="trim($__env->yieldContent('current', 'Dashboard'))"
        />
        <div class="admin-content">@yield('content')</div>
    </main>
</body>
</html>
