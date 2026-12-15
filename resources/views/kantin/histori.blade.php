<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFin Kantin - Histori Transaksi</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    @include('partials.styles')
    <style>
        .filter-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            overflow: hidden;
        }

        .filter-controls {
            display: grid;
            grid-template-columns: 1fr 1fr 1.2fr auto;
            gap: 1rem;
            padding: 1.25rem 1.5rem;
            align-items: flex-end;
        }

        @media (max-width: 992px) {
            .filter-controls {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 600px) {
            .filter-controls {
                grid-template-columns: 1fr;
            }
        }

        .input-field label {
            display: block;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 0.4rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .input-field .form-control {
            width: 100%;
            height: 40px;
            padding: 0 0.85rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.88rem;
            color: var(--text-main);
            background: #ffffff;
            transition: all 0.15s ease-in-out;
        }

        .input-field .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .action-buttons {
            display: flex;
            gap: 0.6rem;
            align-items: center;
        }

        .btn-filter {
            height: 40px;
            background: #0f172a;
            color: #ffffff;
            padding: 0 1.15rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.15s;
            white-space: nowrap;
        }
        .btn-filter:hover {
            background: #334155;
        }

        .btn-cetak {
            height: 40px;
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
            color: #ffffff;
            padding: 0 1.15rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(37,99,235,0.25);
            transition: all 0.15s;
            white-space: nowrap;
        }
        .btn-cetak:hover {
            box-shadow: 0 4px 10px rgba(37,99,235,0.35);
            transform: translateY(-1px);
        }

        .filter-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid var(--border-color);
            font-size: 0.82rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .filter-info {
            color: var(--text-muted);
        }

        .filter-stats {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .stat-pill.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .stat-pill.success strong {
            color: #047857;
            font-weight: 700;
        }
        .stat-pill.primary {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        .stat-pill.primary strong {
            color: #1d4ed8;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <img src="/logo.png" alt="MyFin" onerror="this.onerror=null; this.src='https://via.placeholder.com/80x40?text=MyFin';">
            <span>Kantin</span>
        </div>
        <a href="/kantin" class="nav-item">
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
        <a href="/kantin/histori" class="nav-item active">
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
                <h1>Histori Transaksi</h1>
                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:2px;">
                    Stand: <strong>{{ $kantin->nama_kantin ?? 'Stand Kantin' }}</strong> &bull; Total Transaksi: {{ $transactions->count() }} Data
                </p>
            </div>
            <div class="user-info">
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
            
            <!-- Filter & Action Card (Terpadu, Rapi, & Elegan) -->
            <div class="filter-card">
                <form method="GET" action="{{ route('kantin.histori') }}">
                    <div class="filter-controls">
                        <div class="input-field">
                            <label>Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate }}" required>
                        </div>
                        <div class="input-field">
                            <label>Tanggal Selesai</label>
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}" required>
                        </div>
                        <div class="input-field">
                            <label>Status Transaksi</label>
                            <select name="status" class="form-control">
                                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                                <option value="success" {{ $status === 'success' ? 'selected' : '' }}>Lunas / Berhasil</option>
                                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu</option>
                                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Gagal / Batal</option>
                            </select>
                        </div>
                        <div class="action-buttons">
                            <button type="submit" class="btn-filter">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                                <span>Filter</span>
                            </button>
                            <a href="{{ route('kantin.laporan.cetak', ['type' => 'histori', 'start_date' => $startDate, 'end_date' => $endDate, 'status' => $status]) }}" target="_blank" class="btn-cetak">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                <span>Cetak PDF Histori</span>
                            </a>
                        </div>
                    </div>

                    <!-- Integrated Footer Inside the Card -->
                    <div class="filter-footer">
                        <div class="filter-info">
                            Periode: <strong>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong> &bull; Ditemukan: <strong>{{ $transactions->count() }} transaksi</strong>
                        </div>
                        <div class="filter-stats">
                            <div class="stat-pill success">
                                <span>Transaksi Berhasil:</span>
                                <strong>{{ number_format($totalSuccessCount) }} trx</strong>
                            </div>
                            <div class="stat-pill primary">
                                <span>Omset Terfilter:</span>
                                <strong>Rp {{ number_format($totalOmset, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabel Histori Transaksi Lengkap -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">No</th>
                            <th>Waktu & Tanggal</th>
                            <th>Kode Resi Transaksi</th>
                            <th>Nama Pelanggan</th>
                            <th>Item Menu Dipesan</th>
                            <th style="text-align:right;">Total Bayar</th>
                            <th style="text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($transactions as $trx)
                        <tr>
                            <td style="color:var(--text-muted);">{{ $no++ }}</td>
                            <td style="font-family:'JetBrains Mono', monospace; font-size:0.82rem;">{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                            <td style="font-family:'JetBrains Mono', monospace; font-weight:500; font-size:0.82rem;">{{ $trx->transaction_code }}</td>
                            <td>
                                @if($trx->student)
                                    <div style="font-weight:600;">{{ $trx->student->name }}</div>
                                @else
                                    <span style="color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td>
                                @if($trx->details->isNotEmpty())
                                    <ul style="list-style:none; padding:0; margin:0; font-size:0.85rem;">
                                        @foreach($trx->details as $d)
                                            <li>• {{ $d->menu->nama_menu ?? 'Item' }} <span style="color:var(--text-muted); font-size:0.8rem;">(x{{ $d->qty }})</span></li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span style="color:var(--text-muted); font-size:0.8rem;">-</span>
                                @endif
                            </td>
                            <td style="text-align:right; font-weight:700;">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                            <td style="text-align:center;">
                                @if($trx->status === 'success')
                                    <span class="status-badge active">Lunas</span>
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
                            <td colspan="7" style="text-align:center; color:var(--text-muted); padding: 3rem;">
                                Tidak ada data histori transaksi yang cocok dengan kriteria filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>
