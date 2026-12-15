@props([
    'name',
    'size' => 'sm',
    'strokeWidth' => '1.85',
    'label' => null,
])

@php
    $aliases = [
        'grid' => 'layout-dashboard',
        'dashboard' => 'layout-dashboard',
        'edit' => 'pencil',
        'journal' => 'book-open',
        'chart' => 'chart-no-axes-combined',
        'bank' => 'landmark',
        'trend-up' => 'trending-up',
        'trend-down' => 'trending-down',
        'chevron' => 'chevron-right',
        'logout' => 'log-out',
        'help' => 'circle-help',
        'trash' => 'trash-2',
        'delete' => 'trash-2',
        'close' => 'x',
    ];

    $iconName = $aliases[$name] ?? $name;

    $sizes = [
        'xs' => 14,
        'sm' => 16,
        'btn' => 16,
        'md' => 18,
        'nav' => 19,
        'lg' => 20,
        'xl' => 22,
    ];

    $pixelSize = is_numeric($size) ? (int) $size : ($sizes[$size] ?? 16);
    $sizeClass = is_string($size) && isset($sizes[$size]) ? 'admin-icon--'.$size : '';
@endphp

<i
    data-lucide="{{ $iconName }}"
    width="{{ $pixelSize }}"
    height="{{ $pixelSize }}"
    stroke-width="{{ $strokeWidth }}"
    {{ $attributes->class(['admin-icon', 'lucide-icon', $sizeClass]) }}
    @if ($label)
        role="img"
        aria-label="{{ $label }}"
    @else
        aria-hidden="true"
    @endif
></i>
