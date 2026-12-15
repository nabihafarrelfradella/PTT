<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFin Kantin - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    @include('partials.styles')
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* KPI Cards Grid - Full Daily Focus */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.75rem;
        }
        @media (max-width: 992px) {
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 550px) {
            .kpi-grid { grid-template-columns: 1fr; }
        }

        .kpi-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.25rem 1.4rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 90px;
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #2563eb;
        }
        .kpi-card.green::before { background: #10b981; }
        .kpi-card.purple::before { background: #8b5cf6; }
        .kpi-card.amber::before { background: #f59e0b; }

        .kpi-label {
            font-size: 0.72rem;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.35rem;
        }
        .kpi-val {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.02em;
            white-space: nowrap;
        }
        .kpi-sub {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        /* Charts Section Layout (Above Transaksi Terakhir) */
        .charts-section {
            display: grid;
            grid-template-columns: 1.75fr 1fr;
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        @media (max-width: 992px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        .chart-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            display: flex;
            flex-direction: column;
        }

        .chart-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
        }

        .chart-card-header h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-card-header .badge-period {
            font-size: 0.72rem;
            font-weight: 600;
            background: #eff6ff;
            color: #1d4ed8;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            border: 1px solid #bfdbfe;
        }

        .chart-canvas-wrapper {
            position: relative;
            flex: 1;
            min-height: 250px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Section Header with "Lihat Semua" Link */
        .table-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        .table-header-flex h2 {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }
        .btn-see-all {
            font-size: 0.82rem;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: color 0.15s;
        }
        .btn-see-all:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <img src="/logo.png" alt="MyFin" onerror="this.onerror=null; this.src='https://via.placeholder.com/80x40?text=MyFin';">
            <span>Kantin</span>
        </div>
        <a href="/kantin" class="nav-item active">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Dashboard</span>
        </a>
        <a href="/kantin/menu" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
            <span>Manajemen Menu</span>
        </a>
        <a href="/kantin/rekening" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>Rekening Pencairan</span>
        </a>
        <a href="/kantin/histori" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            <span>Histori Transaksi</span>
        </a>
        <a href="/kantin/laporan" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Laporan</span>
        </a>
        <div class="nav-logout">
            <form method="POST" action="/logout">@csrf
                <button type="submit"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg><span>Logout</span></button>
            </form>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <div>
                <h1>{{ $kantin->nama_kantin ?? 'Stand Kantin' }}</h1>
                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:2px;">
                    Ringkasan Operasional Hari Ini: <strong>{{ \Carbon\Carbon::now()->format('d F Y') }}</strong>
                </p>
            </div>
            <div class="user-info">
                @if($kantin && $kantin->status_verifikasi === 'approved')
                    <span class="status-badge active">Terverifikasi</span>
                @elseif($kantin)
                    <span class="status-badge pending">Menunggu Verifikasi</span>
                @endif
                <div class="avatar">
                    @if(auth()->user()->photo)
                        <img src="{{ auth()->user()->photo_url }}">
                    @else
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    @endif
                </div>
            </div>
        </div>

        <div class="dashboard-area">
            @if(!$kantin)
                <div class="alert alert-danger">Data stand kantin Anda belum ditemukan. Silakan hubungi pengelola kantin.</div>
            @endif

            <!-- 1. Ringkasan Eksekutif KPI Cards (PER HARI INI) -->
            <div class="kpi-grid">
                <div class="kpi-card green">
                    <div class="kpi-label">Pendapatan Hari Ini</div>
                    <div class="kpi-val" style="color:#047857;">Rp {{ number_format($omsetToday, 0, ',', '.') }}</div>
                    <div class="kpi-sub">Omset transaksi lunas hari ini</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Transaksi Hari Ini</div>
                    <div class="kpi-val">{{ number_format($trxTodayCount) }} <span style="font-size:0.85rem; font-weight:500;">trx</span></div>
                    <div class="kpi-sub">Total transaksi berhasil hari ini</div>
                </div>
                <div class="kpi-card purple">
                    <div class="kpi-label">Porsi Terjual Hari Ini</div>
                    <div class="kpi-val">{{ number_format($itemsSoldToday) }} <span style="font-size:0.85rem; font-weight:500;">item</span></div>
                    <div class="kpi-sub">Total makanan & minuman hari ini</div>
                </div>
                <div class="kpi-card amber">
                    <div class="kpi-label">Rata-rata Order Hari Ini</div>
                    <div class="kpi-val">Rp {{ number_format($avgOrderToday, 0, ',', '.') }}</div>
                    <div class="kpi-sub">Nilai belanja rata-rata hari ini</div>
                </div>
            </div>

            <!-- 2. GRAFIK-GRAFIK ANALYTICS (TEPAT DI ATAS TRANSAKSI TERAKHIR) -->
            <div class="charts-section">
                
                <!-- Grafik 1: Tren Penjualan 7 Hari Terakhir -->
                <div class="chart-card">
                    <div class="chart-card-header">
                        <h3>
                            <svg width="18" height="18" fill="none" stroke="#2563eb" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                            <span>Tren Penjualan 7 Hari Terakhir</span>
                        </h3>
                        <span class="badge-period" style="background:#f1f5f9; color:#475569; border-color:#e2e8f0;">Harian (Rp)</span>
                    </div>
                    <div class="chart-canvas-wrapper" style="min-height:260px;">
                        <canvas id="revenueTrendChart"></canvas>
                    </div>
                </div>

                <!-- Grafik 2: Menu Terlaris Hari Ini -->
                <div class="chart-card">
                    <div class="chart-card-header">
                        <h3>
                            <svg width="18" height="18" fill="none" stroke="#10b981" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
                            <span>Menu Terlaris Hari Ini</span>
                        </h3>
                        <span class="badge-period">Hari Ini</span>
                    </div>
                    <div class="chart-canvas-wrapper" style="min-height:260px;">
                        @if(!empty($topMenuLabels) && count($topMenuLabels) > 0)
                            <canvas id="topMenuChart"></canvas>
                        @else
                            <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; text-align:center; padding:1.5rem; color:var(--text-muted);">
                                <svg width="42" height="42" fill="none" stroke="#94a3b8" viewBox="0 0 24 24" style="margin-bottom:0.75rem;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div style="font-weight:600; font-size:0.88rem; color:#475569;">Belum Ada Penjualan Hari Ini</div>
                                <div style="font-size:0.75rem; color:#94a3b8; margin-top:0.35rem; max-width:210px;">
                                    Menu terlaris hari ini akan otomatis tergambar begitu transaksi pertama hari ini lunas.
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <!-- 3. TRANSAKSI TERAKHIR (CUKUP TAMPILKAN 5 SAJA) -->
            <div class="table-header-flex">
                <h2>Transaksi Terakhir (5 Terbaru)</h2>
                <a href="{{ route('kantin.histori') }}" class="btn-see-all">
                    <span>Lihat Semua Histori</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu & Tanggal</th>
                            <th>Kode Transaksi</th>
                            <th>Pembeli</th>
                            <th>Rincian Item</th>
                            <th style="text-align:right;">Total (Rp)</th>
                            <th style="text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $trx)
                        <tr>
                            <td style="font-size:0.85rem;">{{ $trx->created_at->format('d M Y, H:i') }}</td>
                            <td style="font-family:'JetBrains Mono', monospace; font-size:0.82rem; font-weight:500;">
                                {{ $trx->transaction_code }}
                            </td>
                            <td>
                                <div style="font-weight:600;">{{ $trx->student->name ?? '-' }}</div>
                                <div style="font-size:0.75rem; color:var(--text-muted);">{{ $trx->student->nim ?? '' }}</div>
                            </td>
                            <td style="font-size:0.82rem;">
                                @if($trx->details && $trx->details->isNotEmpty())
                                    @foreach($trx->details as $d)
                                        <div>• {{ $d->menu->nama_menu ?? 'Item' }} <span style="color:var(--text-muted);">(x{{ $d->qty }})</span></div>
                                    @endforeach
                                @else
                                    <span style="color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td style="text-align:right; font-weight:700;">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                            <td style="text-align:center;">
                                @if($trx->status === 'success')
                                    <span class="status-badge active">Berhasil</span>
                                @elseif($trx->status === 'pending')
                                    <span class="status-badge pending">Menunggu</span>
                                @elseif($trx->status === 'cancelled')
                                    <span class="status-badge" style="background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1;">Dibatalkan</span>
                                @else
                                    <span class="status-badge danger">Gagal</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align:center; color:var(--text-muted); padding: 2.5rem;">
                                Belum ada transaksi tercatat pada stand ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <!-- Script Chart.js Inisialisasi Grafik -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            // 1. Grafik Tren Penjualan 7 Hari Terakhir
            const revCanvas = document.getElementById('revenueTrendChart');
            if (revCanvas) {
                const revCtx = revCanvas.getContext('2d');
                const revGradient = revCtx.createLinearGradient(0, 0, 0, 240);
                revGradient.addColorStop(0, 'rgba(37, 99, 235, 0.28)');
                revGradient.addColorStop(1, 'rgba(37, 99, 235, 0.01)');

                new Chart(revCtx, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($chartLabels) !!},
                        datasets: [{
                            label: 'Pendapatan (Rp)',
                            data: {!! json_encode($chartRevenue) !!},
                            borderColor: '#2563eb',
                            borderWidth: 2.5,
                            backgroundColor: revGradient,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#2563eb',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { family: 'Inter', size: 12, weight: '600' },
                                bodyFont: { family: 'Inter', size: 12 },
                                padding: 10,
                                displayColors: false,
                                callbacks: {
                                    label: function(context) {
                                        return 'Omset: Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { font: { family: 'Inter', size: 11 }, color: '#64748b' }
                            },
                            y: {
                                grid: { color: '#f1f5f9' },
                                ticks: {
                                    font: { family: 'Inter', size: 11 },
                                    color: '#64748b',
                                    callback: function(value) {
                                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
                                        if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + 'k';
                                        return 'Rp ' + value;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. Grafik Menu Terlaris Hari Ini (Doughnut)
            const menuCanvas = document.getElementById('topMenuChart');
            if (menuCanvas) {
                const menuCtx = menuCanvas.getContext('2d');
                const menuLabels = {!! json_encode($topMenuLabels) !!};
                const menuData = {!! json_encode($topMenuData) !!};

                if (menuLabels.length > 0) {
                    new Chart(menuCtx, {
                        type: 'doughnut',
                        data: {
                            labels: menuLabels,
                            datasets: [{
                                data: menuData,
                                backgroundColor: [
                                    '#2563eb', // Blue
                                    '#10b981', // Emerald
                                    '#f59e0b', // Amber
                                    '#8b5cf6', // Purple
                                    '#ec4899'  // Pink
                                ],
                                borderWidth: 2,
                                borderColor: '#ffffff',
                                hoverOffset: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        font: { family: 'Inter', size: 11 },
                                        boxWidth: 12,
                                        padding: 10
                                    }
                                },
                                tooltip: {
                                    backgroundColor: '#0f172a',
                                    titleFont: { family: 'Inter', size: 12 },
                                    bodyFont: { family: 'Inter', size: 12 },
                                    padding: 10,
                                    callbacks: {
                                        label: function(context) {
                                            return context.label + ': ' + context.parsed + ' porsi';
                                        }
                                    }
                                }
                            },
                            cutout: '65%'
                        }
                    });
                }
            }

        });
    </script>
</body>
</html>
