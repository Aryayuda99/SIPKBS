@props(['current' => 'Dashboard'])

<div class="breadcrumbs">
    <a href="{{ route('admin.index') }}">Beranda</a>
    <x-admin.icon name="chevron-right" size="xs" />
    <span aria-current="page">{{ $current }}</span>
</div>
