
@extends('layouts.admin')

@section('title', 'Pengaturan | Admin Bali Sunaran')
@section('heading', 'Pengaturan')
@section('description', 'Kelola akun admin, daftar akun COA, dan aturan biaya otomatis.')
@section('current', 'Pengaturan')

@section('content')
<style>
    .settings-layout {
        display: grid;
        grid-template-columns: 230px minmax(0, 1fr);
        gap: 22px;
        align-items: start;
        cursor: default;
    }

    .settings-nav,
    .settings-panel {
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 13px;
        padding: 22px;
    }

    .settings-nav h3 {
        margin: 0 0 16px;
        font-size: 15px;
    }

    .settings-nav a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 13px;
        border-radius: 8px;
        color: #667085;
        text-decoration: none;
        margin-bottom: 6px;
        font-size: 14px;
    }

    .settings-nav a.active {
        color: #2864dc;
        background: #edf3ff;
        font-weight: 600;
    }

    .settings-nav a span:first-child { display: inline-flex; align-items: center; gap: 10px; }
    .settings-nav-icon { display: grid; width: 25px; height: 25px; place-items: center; border-radius: 7px; color: #68778f; font-size: 15px; }
    .settings-nav a.active .settings-nav-icon { --icon-cutout-color: #dce8ff; background: #dce8ff; color: #2864dc; }
    .settings-nav-arrow { display: inline-grid; place-items: center; color: #9aa7ba; line-height: 1; }

    .settings-panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; padding-bottom: 17px; margin-bottom: 18px; border-bottom: 1px solid #edf1f6; }
    .settings-panel-heading h2 { margin: 0 0 5px; }
    .settings-panel-heading .settings-description { margin: 0; }
    .settings-count { display: inline-flex; align-items: center; gap: 7px; padding: 7px 11px; border-radius: 30px; background: #edf3ff; color: #2864dc; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .settings-count::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #2864dc; }
    .settings-nav h3 { color: #293851; }

    .settings-panel h2 {
        margin: 0 0 7px;
        font-size: 20px;
        color: #162033;
    }

    .settings-description {
        color: #667085;
        font-size: 13px;
        margin-bottom: 24px;
    }

    .settings-form-group {
        margin-bottom: 18px;
    }

    .settings-form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .settings-form-group input,
    .settings-form-group select {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 12px;
        border: 1px solid #e5eaf1;
        border-radius: 8px;
        background: #f7f9fc;
        font-size: 14px;
    }

    .settings-form-group input:focus,
    .settings-form-group select:focus {
        outline: 2px solid #d7e4ff;
        border-color: #2864dc;
    }

    .settings-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border: 0;
        border-radius: 8px;
        padding: 11px 17px;
        background: #2864dc;
        color: white;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        font-size: 13px;
    }

    .settings-btn-secondary {
        background: #eef2f7;
        color: #344054;
    }

    .settings-btn-danger {
        background: #fff0f0;
        color: #c62828;
    }

    .settings-btn:disabled { opacity: .55; cursor: not-allowed; }
    .settings-btn-small { padding: 8px 11px; font-size: 11px; }
    .settings-actions { display: flex; justify-content: flex-end; gap: 9px; margin-top: 20px; }

    .settings-profile-banner { display: flex; align-items: center; gap: 13px; padding: 17px; margin-bottom: 19px; border-radius: 11px; background: #f3f7fc; }
    .settings-avatar { display: grid; width: 54px; height: 54px; flex: none; place-items: center; border-radius: 14px; background: #e0eaff; color: #2864dc; font-size: 16px; font-weight: 800; }
    .settings-profile-banner strong { display: block; color: #263750; font-size: 13px; }
    .settings-profile-banner small { display: block; margin-top: 4px; color: #73839c; font-size: 11px; }
    .settings-profile-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
    .settings-profile-form-actions { display: flex; justify-content: flex-end; gap: 9px; padding-top: 17px; margin-top: 17px; border-top: 1px solid #edf1f6; }
    .settings-form-group { margin: 0; }
    .settings-form-group label { color: #52627a; font-size: 11px; }
    .settings-form-group label.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .settings-form-group input, .settings-form-group select { background: #fff; padding: 11px 12px; }
    .settings-form-group input[readonly],
    .settings-form-group textarea[readonly] {
        border-color: transparent;
        background: transparent;
        box-shadow: none;
        color: #263750;
        cursor: default;
        pointer-events: none;
    }
    .settings-form-group input[readonly]:focus,
    .settings-form-group textarea[readonly]:focus { outline: none; }
    .settings-account-status { align-self: flex-start; padding: 7px 11px; border-radius: 20px; background: #e8f7ee; color: #16834a; font-size: 10px; font-weight: 700; }

    .settings-section-heading { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 13px; }
    .settings-section-heading h3 { margin: 0; color: #263750; font-size: 15px; }
    .settings-section-heading .settings-description { margin: 0; }
    .settings-layout input:not([readonly]), .settings-layout textarea:not([readonly]) { cursor: text; }
    .settings-layout select, .settings-layout button, .settings-layout a { cursor: pointer; }

    .settings-table-wrap {
        overflow-x: auto;
    }

    .settings-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .settings-table th,
    .settings-table td {
        padding: 13px 10px;
        text-align: left;
        border-bottom: 1px solid #e5eaf1;
        white-space: nowrap;
    }

    .settings-table th {
        color: #667085;
        font-weight: 600;
        background: #f7f9fc;
    }

    .settings-table td:nth-child(2) { color: #263750; font-weight: 600; }
    .settings-code { display: inline-flex; min-width: 34px; justify-content: center; padding: 5px 8px; border-radius: 20px; background: #f0f3f7; color: #596a83; font-size: 10px; font-weight: 700; }
    .settings-category { display: inline-flex; padding: 5px 9px; border-radius: 20px; font-size: 10px; font-weight: 700; }
    .settings-category--aset { background: #eaf1ff; color: #2864dc; }
    .settings-category--liabilitas, .settings-category--ekuitas { background: #fff3e5; color: #bd731a; }
    .settings-category--pendapatan { background: #e8f7ee; color: #16834a; }
    .settings-category--beban { background: #fff0f0; color: #c62828; }

    .settings-status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .settings-status.active {
        background: #e8f7ee;
        color: #16834a;
    }

    .settings-status.inactive {
        background: #f2f4f7;
        color: #667085;
    }

    .settings-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .settings-alert > .admin-icon {
        margin-top: 2px;
    }

    .settings-alert.success {
        background: #e8f7ee;
        color: #16834a;
    }

    .settings-alert.error {
        background: #fff0f0;
        color: #c62828;
    }

    .settings-errors {
        color: #c62828;
        font-size: 12px;
        margin-top: 5px;
    }

    .settings-section {
        padding-top: 22px;
        margin-top: 22px;
        border-top: 1px solid #e5eaf1;
    }

    .settings-inline-form {
        display: inline;
    }

    .settings-note {
        padding: 13px 15px;
        background: #edf4ff;
        border-radius: 8px;
        color: #456895;
        font-size: 12px;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .settings-note strong { display: block; margin-bottom: 3px; color: #2864dc; }
    .settings-cost-list { border-top: 1px solid #edf1f6; }
    .settings-cost-row { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: 20px; padding: 18px 0; border-bottom: 1px solid #edf1f6; }
    .settings-cost-description { display: flex; align-items: center; gap: 12px; }
    .settings-cost-icon { display: grid; width: 38px; height: 38px; flex: none; place-items: center; border-radius: 10px; background: #edf3ff; color: #2864dc; font-size: 16px; }
    .settings-cost-description strong { display: block; color: #293851; font-size: 12px; }
    .settings-cost-description small { display: block; margin-top: 4px; color: #8592a7; font-size: 10px; }
    .settings-cost-value { color: #293851; font-size: 13px; font-weight: 700; white-space: nowrap; }
    .settings-modal-actions { display: flex; justify-content: flex-end; gap: 9px; padding-top: 16px; border-top: 1px solid #edf1f6; }
    [hidden] { display: none !important; }

    @media (max-width: 800px) {
        .settings-layout {
            grid-template-columns: 1fr;
        }

        .settings-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }

        .settings-nav h3 {
            width: 100%;
        }

        .settings-nav a {
            margin: 0;
        }

        .settings-panel-heading { flex-direction: column; }
        .settings-profile-fields { grid-template-columns: 1fr; }
        .settings-cost-row { grid-template-columns: 1fr; gap: 11px; }
    }
</style>

@if(session('success'))
    <div class="settings-alert success">
        <x-admin.icon name="circle-check" size="sm" />
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="settings-alert error">
        <x-admin.icon name="triangle-alert" size="sm" />
        <span>{{ session('error') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="settings-alert error">
        <x-admin.icon name="triangle-alert" size="sm" />
        <div>
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="settings-layout">
    <aside class="settings-nav">
        <h3>Pengaturan Sistem</h3>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'akun']) }}"
           class="{{ $tab === 'akun' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true"><x-admin.icon name="user" size="sm" :class="$tab === 'akun' ? 'icon-active-fill' : ''" /></span>Akun Admin</span><span class="settings-nav-arrow" aria-hidden="true"><x-admin.icon name="chevron-right" size="xs" /></span>
        </a>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'coa']) }}"
           class="{{ $tab === 'coa' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true"><x-admin.icon name="layers" size="sm" :class="$tab === 'coa' ? 'icon-active-fill' : ''" /></span>Chart of Accounts</span><span class="settings-nav-arrow" aria-hidden="true"><x-admin.icon name="chevron-right" size="xs" /></span>
        </a>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'biaya']) }}"
           class="{{ $tab === 'biaya' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true"><x-admin.icon name="settings" size="sm" :class="$tab === 'biaya' ? 'icon-active-fill' : ''" /></span>Aturan Biaya Otomatis</span><span class="settings-nav-arrow" aria-hidden="true"><x-admin.icon name="chevron-right" size="xs" /></span>
        </a>
    </aside>

    <section class="settings-panel">

        {{-- AKUN ADMIN --}}
        @if($tab === 'akun')
            <header class="settings-panel-heading">
                <div><h2>Akun Admin</h2><p class="settings-description">Kelola informasi akun dan keamanan login.</p></div>
                <span class="settings-account-status">Akun Aktif</span>
            </header>

            <div class="settings-profile-banner">
                <span class="settings-avatar" aria-hidden="true">{{ strtoupper(substr(trim($user->name), 0, 2)) }}</span>
                <div><strong>{{ $user->name }}</strong><small>Administrator</small></div>
            </div>

            <form method="POST" action="{{ route('admin.pengaturan.akun.update') }}" data-settings-profile-form data-original-name="{{ $user->name }}">
                @csrf
                @method('PUT')

                <div class="settings-profile-fields">
                    <div class="settings-form-group">
                        <label for="settings-admin-name">Nama Lengkap</label>
                        <input id="settings-admin-name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required data-profile-name tabindex="{{ $errors->has('name') ? '0' : '-1' }}" @if(!$errors->has('name')) readonly @endif>
                        @error('name')<small class="settings-errors">{{ $message }}</small>@enderror
                    </div>
                    <div class="settings-form-group">
                        <label for="settings-admin-email">Email Admin</label>
                        <input id="settings-admin-email" type="email" value="{{ $user->email }}" readonly aria-readonly="true" tabindex="-1">
                    </div>
                </div>

                <div class="settings-profile-form-actions">
                    <button type="button" class="settings-btn settings-btn-secondary" data-profile-cancel @if($errors->has('name')) @else hidden @endif>Batal</button>
                    <button type="button" class="settings-btn" data-profile-edit @if($errors->has('name')) hidden @endif><x-admin.icon name="pencil" size="sm" />Edit</button>
                    <button type="submit" class="settings-btn" data-profile-save @if(!$errors->has('name')) hidden @endif><x-admin.icon name="save" size="sm" />Simpan</button>
                </div>
            </form>
        @endif

        {{-- COA --}}
        @if($tab === 'coa')
            <header class="settings-panel-heading">
                <div><h2>Chart of Accounts (COA)</h2><p class="settings-description">Daftar akun yang digunakan dalam pencatatan keuangan.</p></div>
                <span class="settings-count">{{ $coas->where('is_active', true)->count() }} Akun Aktif</span>
            </header>

            <div class="settings-section">
                <div class="settings-section-heading"><h3>Daftar Akun</h3><span class="settings-description">Total {{ $coas->count() }} akun</span></div>

                <div class="settings-table-wrap">
                    <table class="settings-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Akun</th>
                                <th>Kategori</th>
                                <th>Posisi Normal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($coas as $coa)
                                <tr>
                                    <td><span class="settings-code">{{ $coa->kode_coa }}</span></td>
                                    <td>{{ $coa->nama_tampil }}</td>
                                    <td><span class="settings-category settings-category--{{ \Illuminate\Support\Str::slug($coa->kategori) }}">{{ $coa->kategori }}</span></td>
                                    <td>{{ $coa->posisi_normal }}</td>
                                    <td>
                                        <span class="settings-status {{ $coa->is_active ? 'active' : 'inactive' }}">
                                            {{ $coa->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">Belum ada akun COA.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- BIAYA OTOMATIS --}}
        @if($tab === 'biaya')
            <header class="settings-panel-heading">
                <div><h2>Aturan Biaya Otomatis</h2><p class="settings-description">Nilai default biaya untuk perhitungan pembayaran baru.</p></div>
            </header>

            <div class="settings-cost-list">
                @foreach ([
                    ['type' => 'Upah Pekerja', 'hint' => 'Persentase dari nilai jasa', 'icon' => 'users', 'fallback' => 30, 'unit' => '%'],
                    ['type' => 'Pembuangan Limbah', 'hint' => 'Biaya tetap per pekerjaan', 'icon' => 'truck', 'fallback' => 150000, 'unit' => 'Rp'],
                    ['type' => 'Uang Makan', 'hint' => 'Biaya tetap per pekerjaan', 'icon' => 'utensils', 'fallback' => 50000, 'unit' => 'Rp'],
                ] as $item)
                    @php($setting = $pengaturanBiaya->get($item['type']))
                    <div class="settings-cost-row">
                        <div class="settings-cost-description"><span class="settings-cost-icon" aria-hidden="true"><x-admin.icon :name="$item['icon']" size="md" /></span><span><strong>{{ $item['type'] }}</strong><small>{{ $item['hint'] }}</small></span></div>
                        <span class="settings-cost-value">{{ $item['unit'] }} {{ number_format((float) ($setting?->nilai ?? $item['fallback']), 0, ',', '.') }}</span>
                        <button type="button" class="settings-btn settings-btn-secondary settings-btn-small" data-cost-rule-edit data-type="{{ $item['type'] }}" data-value="{{ $setting?->nilai ?? $item['fallback'] }}"><x-admin.icon name="pencil" size="xs" />Edit</button>
                    </div>
                @endforeach
            </div>
            <div class="settings-note"><strong>Perubahan digunakan untuk pembayaran baru</strong>Nominal biaya pada pembayaran yang sudah tercatat tidak akan dihitung ulang.</div>

            <div class="transaction-modal-backdrop" id="settings-cost-modal" data-modal @if($errors->hasAny(['jenis_biaya', 'nilai'])) data-open-on-load="true" @endif hidden>
                <section class="transaction-modal" role="dialog" aria-modal="true" aria-labelledby="settings-cost-modal-title">
                    <header class="transaction-modal-header"><div><h3 id="settings-cost-modal-title">Edit Aturan Biaya</h3><p>Ubah nilai default biaya otomatis.</p></div><button type="button" class="transaction-modal-close" data-close-modal aria-label="Tutup"><x-admin.icon name="x" size="sm" /></button></header>
                    <form method="POST" action="{{ route('admin.pengaturan.biaya.store') }}" class="transaction-modal-body">
                        @csrf
                        <div class="settings-form-group"><label for="settings-cost-type">Jenis Biaya</label><input id="settings-cost-edit-type" type="hidden" name="jenis_biaya" disabled><select id="settings-cost-type" name="jenis_biaya" required><option value="">Pilih jenis biaya</option>@foreach(['Upah Pekerja', 'Pembuangan Limbah', 'Uang Makan'] as $type)<option value="{{ $type }}" @selected(old('jenis_biaya') === $type)>{{ $type }}</option>@endforeach</select>@error('jenis_biaya')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        <div class="settings-form-group"><label for="settings-cost-value">Nilai</label><input id="settings-cost-value" type="number" name="nilai" value="{{ old('nilai') }}" min="0" max="9999999999999.99" step="0.01" required>@error('nilai')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        <small class="settings-description">Upah Pekerja disimpan sebagai persentase (maksimal 100%). Dua jenis lainnya disimpan sebagai biaya tetap rupiah.</small>
                        <div class="settings-modal-actions"><button type="button" class="settings-btn settings-btn-secondary" data-close-modal>Batal</button><button type="submit" class="settings-btn"><x-admin.icon name="save" size="sm" />Simpan Perubahan</button></div>
                    </form>
                </section>
            </div>
        @endif

    </section>
</div>
@endsection
