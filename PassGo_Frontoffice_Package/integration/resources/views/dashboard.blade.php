@extends('layout')

@section('title', 'Dashboard - PassGo')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="panel mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <div class="section-kicker">Ringkasan PassGo</div>
        <h2 class="h5 mt-1 mb-1">Selamat datang, Administrator</h2>
        <p class="text-secondary mb-0">Pantau destinasi, produk UMKM, perjalanan grup, dan transaksi wisatawan.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="demo-pill"><i class="bi bi-calendar3 me-1"></i>{{ now()->format('d M Y') }}</span>
        <a class="btn btn-outline-secondary btn-sm" href="/frontoffice/" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat Frontoffice</a>
        <a class="btn btn-primary btn-sm" href="{{ route('admin.module', 'group-trip') }}"><i class="bi bi-people me-1"></i>Kelola Trip</a>
    </div>
</div>

@php
    $statCards = [
        'wisata' => ['Destinasi Wisata', 'map', 'Data destinasi PassGo'],
        'paket-tiket' => ['Paket Tiket', 'ticket-perforated', 'Pilihan tiket aktif'],
        'oleh-oleh' => ['Produk Oleh-Oleh', 'bag', 'Katalog UMKM aktif'],
        'pesanan' => ['Pesanan', 'receipt', 'Pesanan web & backoffice'],
        'pembayaran' => ['Pembayaran', 'credit-card', 'Riwayat transaksi'],
        'pickup-locker' => ['Loker Pickup', 'box-seam', 'Loker di semua hub'],
        'mitra-umkm' => ['Mitra UMKM', 'shop', 'Usaha mitra terdaftar'],
        'eco-wallet' => ['Mutasi Eco-Wallet', 'wallet2', 'Saldo dan eco-points'],
        'petugas-hub' => ['Petugas Hub', 'qr-code-scan', 'Operasional pickup hub'],
    ];
    $maxRevenue = max(1, max($revenueByMonth));
    $totalRevenue = array_sum($revenueByMonth);
@endphp
<div class="row g-3 mb-3">
    @foreach ($statCards as $key => [$label, $icon, $caption])
        <div class="col-6 col-xl-3">
            <div class="stat-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-secondary">{{ $label }}</span>
                    <i class="bi bi-{{ $icon }} fs-5" style="color: var(--gold)"></i>
                </div>
                <div class="fs-3 fw-bold">{{ $counts[$key] ?? 0 }}</div>
                <div class="text-secondary small mt-1">{{ $caption }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <a class="panel d-flex align-items-center justify-content-between gap-3 h-100 text-decoration-none" href="{{ route('admin.module', ['module' => 'pesanan', 'q' => 'Menunggu Pembayaran']) }}">
            <div>
                <div class="section-kicker">Perlu dibayar</div>
                <div class="fw-semibold mt-1">Menunggu Pembayaran</div>
                <div class="text-secondary small mt-1">Pesanan QRIS yang belum meminta verifikasi</div>
            </div>
            <span class="fs-3 fw-bold" style="color:var(--gold)">{{ $ordersAwaitingPayment }}</span>
        </a>
    </div>
    <div class="col-md-6">
        <a class="panel d-flex align-items-center justify-content-between gap-3 h-100 text-decoration-none" href="{{ route('admin.module', ['module' => 'pesanan', 'q' => 'Menunggu Verifikasi']) }}">
            <div>
                <div class="section-kicker">Perlu tindakan admin</div>
                <div class="fw-semibold mt-1">Menunggu Verifikasi</div>
                <div class="text-secondary small mt-1">Cocokkan mutasi QRIS sebelum menyetujui</div>
            </div>
            <span class="fs-3 fw-bold" style="color:var(--gold)">{{ $ordersAwaitingVerification }}</span>
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <section class="panel h-100">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <div class="section-kicker">Statistik aktivitas</div>
                    <h2 class="h6 mb-1">Pembayaran Terverifikasi per Bulan</h2>
                    <p class="text-secondary small mb-0">Dihitung dari modul Pembayaran di database PassGo.</p>
                </div>
                <span class="demo-pill">{{ now()->format('Y') }}</span>
            </div>

            <div class="rounded-3 p-3 mb-3" style="background:#f6f9f7;border:1px solid var(--border)">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-secondary small">Pembayaran {{ now()->translatedFormat('F') }}</div>
                        <div class="fs-5 fw-bold">Rp{{ number_format($currentRevenue, 0, ',', '.') }}</div>
                    </div>
                    <span class="demo-pill"><i class="bi bi-database-check me-1"></i>{{ $counts['pembayaran'] }} transaksi tersimpan</span>
                </div>
            </div>

            <div class="revenue-chart" role="img" aria-label="Grafik pendapatan bulanan">
                @foreach ($revenueByMonth as $month => $amount)
                    @php $barHeight = max(15, (int) round(($amount / $maxRevenue) * 100)); @endphp
                    <div class="chart-column" title="{{ $month }}: Rp{{ number_format($amount, 0, ',', '.') }}">
                        <span class="chart-value">Rp{{ number_format($amount / 1000000, 1, ',', '.') }}jt</span>
                        <div class="chart-track"><div class="chart-bar {{ $month === 'Nov' ? 'highlight' : '' }}" style="height: {{ $barHeight }}%"></div></div>
                        <span class="chart-month">{{ $month }}</span>
                    </div>
                @endforeach
            </div>

            <div class="table-responsive mt-4">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Bulan</th><th>Pendapatan</th><th>Porsi tahunan</th></tr></thead>
                    <tbody>
                    @foreach ($revenueByMonth as $month => $amount)
                        <tr>
                            <td>{{ $month }}</td>
                            <td>Rp{{ number_format($amount, 0, ',', '.') }}</td>
                            <td>{{ number_format($totalRevenue > 0 ? ($amount / $totalRevenue) * 100 : 0, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel h-100">
            <div class="section-kicker">Akses cepat</div>
            <h2 class="h6 mb-1">Kelola Fitur PassGo</h2>
            <p class="text-secondary small mb-3">Buka modul operasional yang sering digunakan.</p>
            <div class="d-grid gap-2">
                @foreach (['pesanan' => ['Pesanan & E-Tiket', 'ticket-perforated'], 'keranjang' => ['Keranjang', 'cart'], 'eco-wallet' => ['Eco-Wallet', 'wallet2'], 'petugas-hub' => ['Petugas Hub', 'qr-code-scan'], 'paket-tiket' => ['Paket Tiket', 'ticket-perforated'], 'wisata' => ['Destinasi Wisata', 'map'], 'oleh-oleh' => ['Produk Oleh-Oleh', 'bag'], 'pickup-locker' => ['Loker Pickup', 'box-seam'], 'mitra-umkm' => ['Mitra UMKM', 'shop'], 'group-trip' => ['Group Trip', 'people'], 'pengeluaran-trip' => ['Pengeluaran Trip', 'receipt']] as $slug => [$name, $icon])
                    <a class="quick-link" href="{{ route('admin.module', $slug) }}"><span><i class="bi bi-{{ $icon }} me-2"></i>{{ $name }}</span><i class="bi bi-arrow-up-right"></i></a>
                @endforeach
            </div>
        </section>
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-12">
        <section class="panel">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <div class="section-kicker">Antrean pembayaran QRIS</div>
                    <h2 class="h6 mb-1">Menunggu Verifikasi Admin</h2>
                    <p class="text-secondary small mb-0">Pastikan dana benar-benar masuk sebelum menekan tombol konfirmasi.</p>
                </div>
                <a class="small text-decoration-none" style="color:var(--gold)" href="{{ route('admin.module', 'pesanan') }}">Buka semua pesanan <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Kontak</th><th>Item</th><th>Total</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($verificationQueue as $order)
                        <tr>
                            <td>{{ $order['kode'] ?? '-' }}</td>
                            <td>{{ $order['pelanggan'] ?? '-' }}</td>
                            <td>{{ $order['telepon'] ?? '-' }}</td>
                            <td>{{ $order['item'] ?? '-' }}</td>
                            <td>Rp{{ number_format((int) ($order['total'] ?? 0), 0, ',', '.') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.orders.confirm-payment', $order['id']) }}" onsubmit="return confirm('Pastikan pembayaran QRIS sudah masuk. Konfirmasi pembayaran ini?')">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Konfirmasi</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-3">Belum ada pembayaran yang meminta verifikasi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-xl-7">
        <section class="panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="section-kicker">Transaksi terbaru</div>
                    <h2 class="h6 mb-0">Pesanan Terbaru</h2>
                </div>
                <a class="small text-decoration-none" style="color:var(--gold)" href="{{ route('admin.module', 'pesanan') }}">Lihat semua <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>ID</th><th>Pelanggan</th><th>Item</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order['kode'] ?? '-' }}</td>
                            <td>{{ $order['pelanggan'] ?? '-' }}</td>
                            <td>{{ $order['item'] ?? '-' }}</td>
                            <td>Rp{{ number_format((int) ($order['total'] ?? 0), 0, ',', '.') }}</td>
                            <td><span class="status-badge">{{ $order['status'] ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">Belum ada pesanan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="panel h-100">
            <div class="section-kicker">Pelanggan</div>
            <h2 class="h6 mb-3">Aktivitas Terbaru</h2>
            <div class="d-grid gap-3">
                @forelse ($history as $activity)
                    <div class="activity-row">
                        <span class="activity-icon"><i class="bi bi-clock-history"></i></span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $activity['aktivitas'] ?? 'Aktivitas pengguna' }}</div>
                            <div class="text-secondary small">{{ $activity['pelanggan'] ?? '-' }} · {{ $activity['detail'] ?? '-' }}</div>
                        </div>
                        <span class="text-secondary small text-nowrap">{{ $activity['tanggal'] ?? '' }}</span>
                    </div>
                @empty
                    <div class="text-secondary small">Belum ada aktivitas pengguna.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>

<style>
    .revenue-chart { display:flex; align-items:flex-end; gap:7px; height:165px; padding-top:13px; overflow-x:auto; }
    .chart-column { display:flex; flex:1 0 34px; flex-direction:column; align-items:center; justify-content:flex-end; height:100%; gap:6px; }
    .chart-value { color:var(--muted); font-size:.52rem; white-space:nowrap; }
    .chart-track { display:flex; align-items:flex-end; justify-content:center; width:100%; height:104px; border-radius:5px 5px 0 0; background:#edf3ef; }
    .chart-bar { width:100%; min-height:10px; border-radius:5px 5px 0 0; background:linear-gradient(180deg,#a8e8ce,#0b6751); }
    .chart-bar.highlight { background:linear-gradient(180deg,#c5f1dc,#18895e); }
    .chart-month { color:var(--muted); font-size:.65rem; }
    .quick-link { display:flex; align-items:center; justify-content:space-between; padding:10px 11px; border:1px solid var(--border); border-radius:8px; color:#29483d; text-decoration:none; transition:.15s; }
    .quick-link > i { color:var(--muted); }
    .quick-link:hover { border-color:#b7dfca; background:#eff8f3; color:var(--gold); }
    .status-badge { display:inline-block; padding:4px 7px; border-radius:5px; background:#e4f4ec; color:var(--gold); font-size:.68rem; white-space:nowrap; }
    .activity-row { display:flex; align-items:flex-start; gap:10px; }
    .activity-icon { display:grid; flex:0 0 30px; width:30px; height:30px; place-items:center; border-radius:50%; background:#e4f4ec; color:var(--gold); }
</style>
@endsection
