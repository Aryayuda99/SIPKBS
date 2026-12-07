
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
    .settings-nav a.active .settings-nav-icon { background: #dce8ff; color: #2864dc; }
    .settings-nav-arrow { color: #9aa7ba; font-size: 18px; line-height: 1; }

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
        display: inline-block;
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
    .settings-form-group { margin: 0; }
    .settings-form-group label { color: #52627a; font-size: 11px; }
    .settings-form-group label.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .settings-form-group input, .settings-form-group select { background: #fff; padding: 11px 12px; }
    .settings-form-group input[readonly] { background: #f7f9fc; color: #4d5d75; }
    .settings-account-status { align-self: flex-start; padding: 7px 11px; border-radius: 20px; background: #e8f7ee; color: #16834a; font-size: 10px; font-weight: 700; }

    .settings-add-coa { padding: 0; border: 0; }
    .settings-add-coa summary { display: inline-flex; align-items: center; margin: 0 0 17px; list-style: none; cursor: pointer; }
    .settings-add-coa summary::-webkit-details-marker { display: none; }
    .settings-add-coa summary::before { content: '+'; display: grid; width: 21px; height: 21px; margin-right: 8px; place-items: center; border-radius: 6px; background: #2864dc; color: #fff; font-size: 17px; }
    .settings-add-coa[open] summary::before { content: '−'; }
    .settings-add-form { padding: 17px; margin: 0 0 20px; border: 1px solid #e8edf4; border-radius: 10px; background: #fafcff; }
    .settings-add-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .settings-section-heading { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 13px; }
    .settings-section-heading h3 { margin: 0; color: #263750; font-size: 15px; }
    .settings-section-heading .settings-description { margin: 0; }
    .settings-coa-actions { display: flex; align-items: center; gap: 7px; }
    .settings-coa-actions form { margin: 0; }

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
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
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
    .settings-cost-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(230px, 330px); align-items: center; gap: 20px; padding: 18px 0; border-bottom: 1px solid #edf1f6; }
    .settings-cost-description { display: flex; align-items: center; gap: 12px; }
    .settings-cost-icon { display: grid; width: 38px; height: 38px; flex: none; place-items: center; border-radius: 10px; background: #edf3ff; color: #2864dc; font-size: 16px; }
    .settings-cost-description strong { display: block; color: #293851; font-size: 12px; }
    .settings-cost-description small { display: block; margin-top: 4px; color: #8592a7; font-size: 10px; }
    .settings-cost-input { display: flex; align-items: center; overflow: hidden; border: 1px solid #e3e9f1; border-radius: 8px; }
    .settings-cost-input span { padding: 10px 12px; border-right: 1px solid #e3e9f1; background: #f7f9fc; color: #77859b; font-size: 12px; }
    .settings-cost-input input { min-width: 0; flex: 1; border: 0; border-radius: 0; text-align: right; }
    .settings-cost-input input:focus { outline: 2px solid #d7e4ff; }
    .settings-cost-input input[readonly] { background: #fff; }
    .settings-edit-actions { display: flex; justify-content: flex-end; gap: 9px; padding-top: 17px; margin-top: 17px; border-top: 1px solid #edf1f6; }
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
        .settings-profile-fields, .settings-add-grid { grid-template-columns: 1fr; }
        .settings-cost-row { grid-template-columns: 1fr; gap: 11px; }
    }
</style>

@if(session('success'))
    <div class="settings-alert success">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="settings-alert error">
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="settings-alert error">
        <strong>Periksa kembali data yang dimasukkan:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="settings-layout">
    <aside class="settings-nav">
        <h3>Pengaturan Sistem</h3>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'akun']) }}"
           class="{{ $tab === 'akun' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true">▤</span>Akun Admin</span><span class="settings-nav-arrow" aria-hidden="true">›</span>
        </a>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'coa']) }}"
           class="{{ $tab === 'coa' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true">▣</span>Chart of Accounts</span><span class="settings-nav-arrow" aria-hidden="true">›</span>
        </a>

        <a href="{{ route('admin.pengaturan.index', ['tab' => 'biaya']) }}"
           class="{{ $tab === 'biaya' ? 'active' : '' }}">
            <span><span class="settings-nav-icon" aria-hidden="true">⚙</span>Aturan Biaya Otomatis</span><span class="settings-nav-arrow" aria-hidden="true">›</span>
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
                        <input id="settings-admin-name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required data-profile-name @if(!$errors->has('name')) readonly @endif>
                        @error('name')<small class="settings-errors">{{ $message }}</small>@enderror
                    </div>
                    <div class="settings-form-group">
                        <label for="settings-admin-email">Email Admin</label>
                        <input id="settings-admin-email" type="email" value="{{ $user->email }}" readonly aria-readonly="true">
                    </div>
                </div>

                <div class="settings-edit-actions">
                    <button type="button" class="settings-btn settings-btn-secondary" data-profile-cancel @if($errors->has('name')) @else hidden @endif>Batal</button>
                    <button type="button" class="settings-btn" data-profile-edit @if($errors->has('name')) hidden @endif>✎ &nbsp;Edit</button>
                    <button type="submit" class="settings-btn" data-profile-save @if(!$errors->has('name')) hidden @endif>Simpan</button>
                </div>
            </form>
        @endif

        {{-- COA --}}
        @if($tab === 'coa')
            <header class="settings-panel-heading">
                <div><h2>Chart of Accounts (COA)</h2><p class="settings-description">Daftar akun yang digunakan dalam pencatatan keuangan.</p></div>
                <span class="settings-count">{{ $coas->where('is_active', true)->count() }} Akun Aktif</span>
            </header>

            <details class="settings-add-coa" @if($errors->hasAny(['kode_coa', 'nama_akun', 'kategori', 'posisi_normal'])) open @endif>
                <summary class="settings-btn">Tambah Akun COA</summary>
                <form class="settings-add-form" method="POST" action="{{ route('admin.pengaturan.coa.store') }}">
                @csrf

                    <div class="settings-add-grid">
                        <div class="settings-form-group"><label for="settings-coa-code">Kode Akun</label><input id="settings-coa-code" type="text" name="kode_coa" value="{{ old('kode_coa') }}" maxlength="3" minlength="3" pattern="[0-9]{3}" placeholder="Contoh: 508" required>@error('kode_coa')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        <div class="settings-form-group"><label for="settings-coa-name">Nama Akun</label><input id="settings-coa-name" type="text" name="nama_akun" value="{{ old('nama_akun') }}" maxlength="100" placeholder="Nama akun" required>@error('nama_akun')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        <div class="settings-form-group"><label for="settings-coa-category">Kategori</label><select id="settings-coa-category" name="kategori" required><option value="">Pilih kategori</option>@foreach(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'Beban'] as $kategori)<option value="{{ $kategori }}" @selected(old('kategori') === $kategori)>{{ $kategori }}</option>@endforeach</select>@error('kategori')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        <div class="settings-form-group"><label for="settings-coa-normal">Saldo Normal</label><select id="settings-coa-normal" name="posisi_normal" required><option value="">Pilih posisi normal</option><option value="Debit" @selected(old('posisi_normal') === 'Debit')>Debit</option><option value="Kredit" @selected(old('posisi_normal') === 'Kredit')>Kredit</option></select>@error('posisi_normal')<small class="settings-errors">{{ $message }}</small>@enderror</div>
                    </div>
                    <div class="settings-actions"><button type="submit" class="settings-btn">Tambah Akun</button></div>
                </form>
            </details>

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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($coas as $coa)
                                <tr>
                                    <td><span class="settings-code">{{ $coa->kode_coa }}</span></td>
                                    <td>{{ $coa->nama_akun }}</td>
                                    <td><span class="settings-category settings-category--{{ \Illuminate\Support\Str::slug($coa->kategori) }}">{{ $coa->kategori }}</span></td>
                                    <td>{{ $coa->posisi_normal }}</td>
                                    <td>
                                        <span class="settings-status {{ $coa->is_active ? 'active' : 'inactive' }}">
                                            {{ $coa->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="settings-coa-actions">
                                            @if($coa->isSystemAccount())
                                                <button type="button" class="settings-btn settings-btn-secondary settings-btn-small" disabled>Akun Inti</button>
                                            @else
                                                <form method="POST" action="{{ route('admin.pengaturan.coa.toggle', $coa->id_coa) }}" onsubmit="return confirm('Ubah status akun COA ini?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="settings-btn settings-btn-small {{ $coa->is_active ? 'settings-btn-danger' : 'settings-btn-secondary' }}">{{ $coa->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.pengaturan.coa.destroy', $coa->id_coa) }}" onsubmit="return confirm('Hapus COA tambahan ini? Jika sudah digunakan, akun akan dinonaktifkan agar histori tetap tersimpan.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="settings-btn settings-btn-danger settings-btn-small">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">Belum ada akun COA.</td>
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
                <div><h2>Aturan Biaya Otomatis</h2><p class="settings-description">Nilai default perhitungan biaya pada pekerjaan baru.</p></div>
            </header>

            <form method="POST" action="{{ route('admin.pengaturan.biaya.update') }}" data-settings-cost-form>
                @csrf
                @method('PUT')

                <div class="settings-cost-list">
                    @foreach ([
                        ['key' => 'upah', 'type' => 'Upah Pekerja', 'label' => 'Upah Pekerja', 'hint' => 'Persentase dari nilai jasa', 'icon' => '▣', 'unit' => '%', 'fallback' => 30, 'step' => '0.01', 'max' => 100],
                        ['key' => 'limbah', 'type' => 'Pembuangan Limbah', 'label' => 'Pembuangan Limbah', 'hint' => 'Biaya tetap per pekerjaan', 'icon' => '▦', 'unit' => 'Rp', 'fallback' => 150000, 'step' => '1', 'max' => 9999999999999],
                        ['key' => 'makan', 'type' => 'Uang Makan', 'label' => 'Uang Makan', 'hint' => 'Biaya tetap per pekerjaan', 'icon' => '▤', 'unit' => 'Rp', 'fallback' => 50000, 'step' => '1', 'max' => 9999999999999],
                    ] as $item)
                        @php($setting = $pengaturanBiaya->get($item['type']))
                        <div class="settings-cost-row">
                            <div class="settings-cost-description"><span class="settings-cost-icon" aria-hidden="true">{{ $item['icon'] }}</span><span><strong>{{ $item['label'] }}</strong><small>{{ $item['hint'] }}</small></span></div>
                            <div class="settings-form-group"><label class="sr-only" for="settings-cost-{{ $item['key'] }}">{{ $item['label'] }}</label><div class="settings-cost-input"><span aria-hidden="true">{{ $item['unit'] }}</span><input id="settings-cost-{{ $item['key'] }}" type="number" name="{{ $item['key'] }}" value="{{ old($item['key'], $setting?->nilai ?? $item['fallback']) }}" min="0" max="{{ $item['max'] }}" step="{{ $item['step'] }}" required data-settings-cost-field data-original-value="{{ $setting?->nilai ?? $item['fallback'] }}" @if(!$errors->has($item['key'])) readonly @endif></div>@error($item['key'])<small class="settings-errors">{{ $message }}</small>@enderror</div>
                        </div>
                    @endforeach
                </div>

                <div class="settings-note"><strong>Perubahan digunakan untuk pembayaran baru</strong>Nominal biaya pada pembayaran yang sudah tercatat tidak akan dihitung ulang.</div>

                <div class="settings-edit-actions">
                    <button type="button" class="settings-btn settings-btn-secondary" data-cost-cancel @if(!$errors->hasAny(['upah', 'limbah', 'makan'])) hidden @endif>Batal</button>
                    <button type="button" class="settings-btn" data-cost-edit @if($errors->hasAny(['upah', 'limbah', 'makan'])) hidden @endif>✎ &nbsp;Edit</button>
                    <button type="submit" class="settings-btn" data-cost-save @if(!$errors->hasAny(['upah', 'limbah', 'makan'])) hidden @endif>Simpan</button>
                </div>
            </form>
        @endif

    </section>
</div>
@endsection
