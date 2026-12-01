@props([
    'heading' => 'Dashboard',
    'description' => 'Ringkasan kondisi keuangan Bali Sunaran',
    'current' => 'Dashboard',
])

<header class="admin-topbar">
    <div class="page-heading">
        <x-admin.breadcrumb :current="$current" />
        <h1>{{ $heading }}</h1>
        <p>{{ $description }}</p>
    </div>
    <div class="topbar-user">
        <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
        <span><strong>{{ auth()->user()->name ?? 'Admin Bali Sunaran' }}</strong><small>Administrator</small></span>
    </div>
</header>
