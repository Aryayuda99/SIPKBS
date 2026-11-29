@props(['name', 'class' => ''])

<svg class="admin-icon {{ $class }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('grid')<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>@break
        @case('edit')<path d="m15 5 4 4M4 20l4.3-1 10.5-10.5a2.1 2.1 0 0 0-3-3L5.3 16 4 20Z"/>@break
        @case('history')<path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>@break
        @case('journal')<path d="M5 4h14a1 1 0 0 1 1 1v14H6a2 2 0 0 1-2-2V5a1 1 0 0 1 1-1Z"/><path d="M8 9h8M8 13h6M4 17a2 2 0 0 0 2 2"/>@break
        @case('chart')<path d="M4 20V11M10 20V5M16 20v-8M22 20H2"/>@break
        @case('settings')<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z" transform="translate(-1 -1)"/>@break
        @case('wallet')<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 9h18M16 14h2M6 6V4a1 1 0 0 1 1-1h11"/>@break
        @case('bank')<path d="m3 9 9-6 9 6M5 10v8m5-8v8m8-8v8m3 3H3M2 21h20"/>@break
        @case('trend-up')<path d="m3 17 6-6 4 4 8-9M15 6h6v6"/>@break
        @case('trend-down')<path d="m3 7 6 6 4-4 8 9M15 18h6v-6"/>@break
        @case('briefcase')<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 12h18m-11 0v2h4v-2"/>@break
        @case('chevron')<path d="m9 18 6-6-6-6"/>@break
        @case('logout')<path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>@break
        @case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
        @case('help')<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.5 1.5c-1 1.1-2.1 1.4-2.1 3M12 17h.01"/>@break
    @endswitch
</svg>
