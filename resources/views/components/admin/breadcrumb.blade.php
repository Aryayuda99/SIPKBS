@props(['current' => 'Dashboard'])

<div class="breadcrumbs">
    <a href="{{ route('admin.index') }}">Beranda</a>
    <span aria-hidden="true">›</span>
    <span aria-current="page">{{ $current }}</span>
</div>
