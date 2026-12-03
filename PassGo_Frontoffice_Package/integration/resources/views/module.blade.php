@extends('layout')

@section('title', $label . ' - PassGo')
@section('page-title', $label)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <div class="section-kicker">Manajemen PassGo</div>
        <h2 class="h5 mb-0">{{ $label }}</h2>
    </div>
    <div class="d-flex gap-2">
        @if ($module === 'pesanan')
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.export.orders') }}"><i class="bi bi-download me-1"></i>Export CSV</a>
        @endif
        <button class="btn btn-primary btn-sm js-open-record-modal" type="button" data-mode="create">
            <i class="bi bi-plus-lg me-1"></i>Tambah {{ $label }}
        </button>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<section class="panel">
    <form class="mb-3" method="GET">
        <div class="input-group">
            <span class="input-group-text" style="background:#ffffff;border-color:var(--border);color:var(--muted)"><i class="bi bi-search"></i></span>
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari data {{ strtolower($label) }}...">
            @if (request()->filled('q'))
                <a class="btn btn-outline-secondary" href="{{ route('admin.module', $module) }}">Reset</a>
            @endif
            <button class="btn btn-primary" type="submit">Cari</button>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-secondary small">{{ count($rows) }} data ditemukan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    @foreach ($fields as $fieldLabel)
                        <th>{{ $fieldLabel }}</th>
                    @endforeach
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($fields as $key => $fieldLabel)
                        <td>{{ $row[$key] ?? '-' }}</td>
                    @endforeach
                    <td>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-secondary js-open-record-modal" type="button" data-mode="edit" data-record="{{ json_encode($row) }}" aria-label="Edit data">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            @if ($module === 'pesanan' && ($row['status'] ?? '') === 'Menunggu Verifikasi')
                                <form method="POST" action="{{ route('admin.orders.confirm-payment', $row['id']) }}" onsubmit="return confirm('Pastikan dana QRIS benar-benar masuk sebelum menyetujui pembayaran ini.')">
                                    @csrf
                                    <button class="btn btn-sm btn-primary text-nowrap" type="submit"><i class="bi bi-check2-circle me-1"></i>Konfirmasi</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.module.destroy', [$module, $row['id']]) }}" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Hapus data"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($fields) + 1 }}" class="text-center text-secondary py-4">Tidak ada data yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

@php
    $defaultStatus = match ($module) {
        'pesanan' => 'Menunggu Pembayaran',
        'pickup-locker' => 'Kosong',
        'galeri' => 'Tampil',
        'pembayaran', 'eco-wallet' => 'Menunggu Verifikasi',
        'ulasan' => 'Menunggu Moderasi',
        'tagihan-anggota' => 'BELUM_LUNAS',
        default => array_key_first($statusOptions) ?? '',
    };
@endphp

<div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="background:var(--surface);border:1px solid var(--border)">
            <form id="recordForm" method="POST" enctype="multipart/form-data"
                  action="{{ route('admin.module.store', $module) }}"
                  data-store-url="{{ route('admin.module.store', $module) }}"
                  data-update-url="{{ route('admin.module.update', [$module, '__RECORD_ID__']) }}">
                @csrf
                <input id="recordMethod" type="hidden" name="_method" value="" disabled>
                <input id="recordMode" type="hidden" name="_record_mode" value="{{ old('_record_mode') }}">
                <input id="recordId" type="hidden" name="_record_id" value="{{ old('_record_id') }}">
                <div class="modal-header" style="border-color:var(--border)">
                    <div>
                        <div class="section-kicker">Manajemen PassGo</div>
                        <h2 class="modal-title fs-5" id="recordModalTitle">Tambah {{ $label }}</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @foreach ($fields as $key => $fieldLabel)
                            <div class="col-md-{{ in_array($key, ['deskripsi', 'komentar', 'info', 'detail'], true) ? '12' : '6' }}">
                                <label class="form-label" for="recordField-{{ $key }}">{{ $fieldLabel }}</label>
                                                @if ($key === 'status')
                                                    <select class="form-select record-field" id="recordField-{{ $key }}" name="{{ $key }}" data-field="{{ $key }}" data-default-value="{{ $defaultStatus }}" required>
                                        <option value="">Pilih status</option>
                                        @foreach ($statusOptions as $statusValue => $statusLabel)
                                                            <option value="{{ $statusValue }}" @selected(old($key, $defaultStatus) === $statusValue)>{{ $statusLabel }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($module === 'wisata' && $key === 'rating')
                                    <select class="form-select record-field" id="recordField-{{ $key }}" name="{{ $key }}" data-field="{{ $key }}" required>
                                        <option value="">Pilih rating</option>
                                        @foreach (range(1, 5) as $rating)
                                            <option value="{{ $rating }}" @selected((string) old($key) === (string) $rating)>{{ $rating }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($module === 'wisata' && in_array($key, ['jam', 'jam_tutup'], true))
                                    <select class="form-select record-field" id="recordField-{{ $key }}" name="{{ $key }}" data-field="{{ $key }}" data-default-value="{{ $key === 'jam' ? '08:00' : '17:00' }}" required>
                                        <option value="">Pilih jam</option>
                                        @foreach (range(1, 24) as $hour)
                                            @php($time = sprintf('%02d:00', $hour))
                                            <option value="{{ $time }}" @selected(old($key) === $time)>{{ $time }}</option>
                                        @endforeach
                                    </select>
                                @elseif (in_array($key, ['eco_certified', 'suhu_dingin', 'preorder', 'best_seller'], true))
                                    <select class="form-select record-field" id="recordField-{{ $key }}" name="{{ $key }}" data-field="{{ $key }}">
                                        <option value="">Pilih opsi</option>
                                        <option value="Ya" @selected(old($key) === 'Ya')>Ya</option>
                                        <option value="Tidak" @selected(old($key) === 'Tidak')>Tidak</option>
                                    </select>
                                @elseif (in_array($key, ['deskripsi', 'komentar', 'info', 'detail'], true))
                                    <textarea class="form-control record-field" id="recordField-{{ $key }}" name="{{ $key }}" rows="2" data-field="{{ $key }}" {{ $key === 'gambar' ? '' : 'required' }}>{{ old($key) }}</textarea>
                                @else
                                    <input class="form-control record-field" id="recordField-{{ $key }}" name="{{ $key }}" type="{{ in_array($key, ['harga', 'stok', 'jumlah', 'subtotal', 'nominal', 'saldo', 'eco_points', 'anggota', 'anggaran', 'terpakai', 'kapasitas', 'rating', 'total', 'per_orang', 'orang', 'wisata', 'kuliner', 'umkm', 'sisa'], true) ? 'number' : 'text' }}" @if (in_array($key, ['harga', 'stok', 'jumlah', 'subtotal', 'nominal', 'saldo', 'eco_points', 'anggota', 'anggaran', 'terpakai', 'kapasitas', 'total', 'per_orang', 'orang', 'wisata', 'kuliner', 'umkm', 'sisa'], true)) min="0" step="1" @endif data-field="{{ $key }}" value="{{ old($key) }}" {{ $key === 'gambar' ? '' : 'required' }}>
                                @endif
                            </div>
                        @endforeach
                        @if (array_key_exists('gambar', $fields))
                            <div class="col-12">
                                <label class="form-label" for="recordPhoto">Unggah foto (opsional)</label>
                                <input class="form-control" id="recordPhoto" name="foto" type="file" accept="image/*">
                                <div class="form-text text-secondary">Pilih foto jika ingin mengganti path foto yang diisi di atas.</div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer" style="border-color:var(--border)">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" id="recordSubmit" type="submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    #recordModal {
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    #recordModal .modal-dialog {
        height: calc(100% - 1rem);
        max-height: calc(100vh - 1rem);
        margin: .5rem auto;
    }

    #recordModal .modal-content {
        height: 100%;
        max-height: 100%;
        min-height: 0;
        overflow: hidden;
    }

    #recordModal .modal-content > #recordForm {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    #recordModal .modal-header,
    #recordModal .modal-footer {
        flex: 0 0 auto;
    }

    #recordModal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    @media (max-height: 575.98px) {
        #recordModal .modal-dialog {
            height: calc(100% - .5rem);
            max-height: calc(100vh - .5rem);
            margin: .25rem auto;
        }
    }
</style>

<script>
    (() => {
        const form = document.getElementById('recordForm');
        const modalElement = document.getElementById('recordModal');
        const method = document.getElementById('recordMethod');
        const mode = document.getElementById('recordMode');
        const recordId = document.getElementById('recordId');
        const title = document.getElementById('recordModalTitle');
        const submit = document.getElementById('recordSubmit');
        const fields = form.querySelectorAll('.record-field');
        const moduleLabel = @json($label);
        const module = @json($module);

        function showModal() {
            modalElement.classList.add('show');
            modalElement.style.display = 'block';
            modalElement.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            backdrop.dataset.recordModalBackdrop = 'true';
            document.body.appendChild(backdrop);
        }

        function hideModal() {
            modalElement.classList.remove('show');
            modalElement.style.display = 'none';
            modalElement.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            document.querySelector('[data-record-modal-backdrop]')?.remove();
        }

        function prepareForm(formMode, record = {}) {
            const isEdit = formMode === 'edit';
            const values = { ...record };
            if (module === 'wisata' && typeof values.jam === 'string') {
                const hours = values.jam.match(/^(\d{1,2}:\d{2})(?:\s*-\s*(\d{1,2}:\d{2}))?$/);
                if (hours) {
                    values.jam = hours[1];
                    values.jam_tutup = values.jam_tutup || hours[2] || '';
                }
            }
            form.action = isEdit
                ? form.dataset.updateUrl.replace('__RECORD_ID__', encodeURIComponent(record.id))
                : form.dataset.storeUrl;
            method.disabled = !isEdit;
            method.value = isEdit ? 'PUT' : '';
            mode.value = formMode;
            recordId.value = isEdit ? record.id : '';
            title.textContent = `${isEdit ? 'Edit' : 'Tambah'} ${moduleLabel}`;
            submit.textContent = isEdit ? 'Simpan Perubahan' : 'Tambah Data';
            fields.forEach((field) => {
                field.querySelectorAll('option[data-legacy-value]').forEach((option) => option.remove());
                const value = isEdit
                    ? (values[field.dataset.field] ?? '')
                    : (field.dataset.defaultValue ?? '');
                if (field.dataset.field === 'status' && module === 'pesanan') {
                    const paymentStatuses = ['Dibayar', 'Lunas'];
                    const settledStatuses = [
                        ...paymentStatuses, 'Diproses', 'Disiapkan UMKM', 'Siap Diambil', 'Selesai',
                    ];
                    const awaitingVerification = values.status === 'Menunggu Verifikasi';
                    const canMarkPaid = isEdit && (awaitingVerification || [
                        'Menunggu Verifikasi', 'Dibayar', 'Lunas', 'Diproses',
                        'Disiapkan UMKM', 'Siap Diambil', 'Selesai',
                    ].includes(String(values.status || '')));
                    field.querySelectorAll('option').forEach((option) => {
                        if (settledStatuses.includes(option.value)) {
                            option.disabled = !canMarkPaid
                                || (awaitingVerification && !paymentStatuses.includes(option.value));
                        }
                    });
                }
                if (field.tagName === 'SELECT' && value !== '' && ![...field.options].some((option) => option.value === String(value))) {
                    const legacyOption = new Option(`Nilai tersimpan (${value})`, value);
                    legacyOption.dataset.legacyValue = 'true';
                    field.add(legacyOption);
                }
                field.value = value;
            });
            const photo = document.getElementById('recordPhoto');
            if (photo) photo.value = '';
        }

        form.addEventListener('submit', (event) => {
            const status = form.querySelector('[data-field="status"]')?.value;
            if (module === 'pesanan' && ['Dibayar', 'Lunas'].includes(status)
                && !window.confirm('Pastikan dana sudah benar-benar masuk sebelum memverifikasi pembayaran. Lanjutkan?')) {
                event.preventDefault();
            }
        });

        document.querySelectorAll('.js-open-record-modal').forEach((button) => {
            button.addEventListener('click', () => {
                let record = {};
                if (button.dataset.mode === 'edit') {
                    record = JSON.parse(button.dataset.record);
                }
                prepareForm(button.dataset.mode, record);
                showModal();
            });
        });

        modalElement.querySelectorAll('[data-bs-dismiss="modal"]').forEach((button) => {
            button.addEventListener('click', hideModal);
        });
        modalElement.addEventListener('click', (event) => {
            if (event.target === modalElement) hideModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modalElement.classList.contains('show')) hideModal();
        });

        @if ($errors->any() && old('_record_mode'))
            const previousMode = @json(old('_record_mode'));
            const previousId = @json(old('_record_id'));
            const wasEdit = previousMode === 'edit';
            form.action = wasEdit
                ? form.dataset.updateUrl.replace('__RECORD_ID__', encodeURIComponent(previousId))
                : form.dataset.storeUrl;
            method.disabled = !wasEdit;
            method.value = wasEdit ? 'PUT' : '';
            title.textContent = `${wasEdit ? 'Edit' : 'Tambah'} ${moduleLabel}`;
            submit.textContent = wasEdit ? 'Simpan Perubahan' : 'Tambah Data';
            showModal();
        @endif
    })();
</script>
@endsection
