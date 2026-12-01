<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Bali Sunaran')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-page">
    <x-admin.sidebar />
    <main class="admin-main">
        <x-admin.navbar />
        <div class="admin-content">@yield('content')</div>
    </main>
</body>
</html>
