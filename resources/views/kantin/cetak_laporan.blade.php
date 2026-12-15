<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        @if($type === 'histori')
            Laporan Histori Transaksi - {{ $kantin->nama_kantin ?? 'Stand' }}
        @elseif($type === 'all')
            Laporan Penjualan Lengkap - {{ $kantin->nama_kantin ?? 'Stand' }}
        @else
            Laporan Rekapitulasi Produk - {{ $kantin->nama_kantin ?? 'Stand' }}
        @endif
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        :root {
            --primary: #0f172a;
            --blue: #2563eb;
            --gray-100: #f8fafc;
            --gray-200: #e2e8f0;
            --gray-500: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background: #cbd5e1;
            color: var(--primary);
            padding: 1.5rem 1rem 3rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Top Action Bar - Non-overlapping directly above paper */
        .action-bar-wrapper {
            width: 210mm;
            max-width: 100%;
            margin-bottom: 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #0f172a;
            padding: 0.85rem 1.25rem;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            gap: 1rem;
            flex-wrap: wrap;
        }



        .action-buttons {
            display: flex;
            gap: 0.6rem;
            align-items: center;
        }

        .btn-act {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-download-pdf {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.35);
        }
        .btn-download-pdf:hover { background: #b91c1c; transform: translateY(-1px); }

        .btn-print-native {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
        }
        .btn-print-native:hover { background: #1e40af; transform: translateY(-1px); }

        .btn-back {
            background: rgba(255, 255, 255, 0.12);
            color: white;
        }
        .btn-back:hover { background: rgba(255, 255, 255, 0.2); }

        /* A4 Paper Container */
        .page-container {
            width: 210mm;
            min-height: 297mm;
            padding: 16mm 20mm;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            border-radius: 4px;
            position: relative;
        }

        /* Kop Surat */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
            border-bottom: 2.5px solid var(--primary);
            padding-bottom: 1.15rem;
            margin-bottom: 1.5rem;
        }

        .brand-section {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .brand-logo {
            height: 46px;
            object-fit: contain;
        }

        .brand-text h2 {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.03em;
            line-height: 1.2;
        }

        .brand-text p {
            font-size: 0.74rem;
            color: var(--gray-500);
            font-weight: 500;
            margin-top: 2px;
        }

        .doc-meta {
            text-align: right;
            flex-shrink: 0;
            white-space: nowrap;
            line-height: 1.45;
        }

        .doc-meta .doc-no {
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--primary);
            font-family: 'JetBrains Mono', monospace;
        }

        .doc-meta .doc-date {
            font-size: 0.7rem;
            color: var(--gray-500);
            font-family: 'Inter', sans-serif;
            font-variant-numeric: tabular-nums;
            margin-top: 2px;
        }

        /* Title Banner */
        .title-banner {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .title-banner h1 {
            font-size: 1.25rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--primary);
        }

        .title-banner .period-text {
            font-size: 0.85rem;
            color: #475569;
            font-weight: 500;
            margin-top: 0.25rem;
        }

        /* Information Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            background: var(--gray-100);
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            font-size: 0.82rem;
        }

        .meta-col p {
            margin-bottom: 0.35rem;
            display: flex;
        }
        .meta-col p:last-child { margin-bottom: 0; }
        .meta-col .lbl {
            width: 130px;
            color: var(--gray-500);
            font-weight: 500;
        }
        .meta-col .val {
            font-weight: 700;
            color: var(--primary);
            flex: 1;
        }

        /* Summary Metric Cards - Perfectly Aligned & Uniform Height */
        .summary-boxes {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-bottom: 1.5rem;
        }

        .sum-box {
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            padding: 0.85rem 0.9rem;
            background: #ffffff;
            border-top: 3.5px solid var(--primary);
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 82px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        .sum-box.green { border-top-color: #10b981; }
        .sum-box.blue { border-top-color: #2563eb; }
        .sum-box.purple { border-top-color: #8b5cf6; }
        .sum-box.amber { border-top-color: #f59e0b; }

        .sum-box .title {
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.35rem;
            white-space: nowrap;
        }
        .sum-box .num {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary);
            white-space: nowrap;
            letter-spacing: -0.02em;
        }

        /* Section Heading */
        .sub-heading {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sub-heading::before {
            content: '';
            display: inline-block;
            width: 4px;
            height: 14px;
            background: #0f172a;
            border-radius: 2px;
        }

        /* Tables */
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            margin-bottom: 1.75rem;
        }

        table.report-table th, table.report-table td {
            padding: 0.55rem 0.65rem;
            border: 1px solid var(--gray-200);
            text-align: left;
        }

        table.report-table th {
            background: #f1f5f9;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.02em;
        }

        table.report-table tr:nth-child(even) td {
            background: #fafbfc;
        }

        table.report-table tr.total-row td {
            background: #eff6ff;
            font-weight: 800;
            font-size: 0.82rem;
            border-top: 2px solid #93c5fd;
        }

        .badge-status {
            display: inline-block;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.15rem 0.45rem;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .badge-status.success { background: #dcfce7; color: #15803d; }
        .badge-status.pending { background: #fef3c7; color: #b45309; }
        .badge-status.failed { background: #fee2e2; color: #b91c1c; }



        /* Footer Watermark */
        .report-footer {
            margin-top: 2rem;
            padding-top: 0.75rem;
            border-top: 1px dashed var(--gray-200);
            display: flex;
            justify-content: space-between;
            font-size: 0.68rem;
            color: var(--gray-500);
        }

        /* Print Media Query */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .action-bar-wrapper {
                display: none !important;
            }
            .page-container {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
            @page {
                size: A4 portrait;
                margin: 15mm 15mm 15mm 15mm;
            }
        }
    </style>
</head>
<body>

    @php
        $targetBack = ($type === 'histori')
            ? route('kantin.histori', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $status])
            : route('kantin.laporan', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $status]);
    @endphp
    <!-- Action Bar Bersih -->
    <div class="action-bar-wrapper">
        <div style="display:flex; align-items:center; gap:0.75rem;">
            <a href="{{ $targetBack }}" onclick="if(window.opener){window.close();return false;}" class="btn-act btn-back">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Kembali</span>
            </a>
            <span style="color:#94a3b8; font-size:0.8rem; font-weight:500;">
                @if($type === 'histori')
                    Pratinjau Dokumen: <strong>Histori Transaksi</strong>
                @else
                    Pratinjau Dokumen: <strong>Rekapitulasi Produk</strong>
                @endif
            </span>
        </div>
        <div class="action-buttons">
            <button onclick="downloadAsPdf()" class="btn-act btn-download-pdf">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh File PDF</span>
            </button>
            <button onclick="window.print()" class="btn-act btn-print-native">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak Browser</span>
            </button>
        </div>
    </div>

    <!-- The Printable Document Container -->
    <div class="page-container" id="printableReport">
        
        <!-- Header / Kop Surat -->
        <div class="report-header">
            <div class="brand-section">
                <img src="/logo.png" alt="MyFin" class="brand-logo" onerror="this.onerror=null; this.src='https://via.placeholder.com/120x45?text=MyFin';">
                <div class="brand-text">
                    <h2>MYFIN SMART CANTEEN</h2>
                    <p>Sistem Kasir Kantin Mandiri & Pembayaran Biometrik</p>
                </div>
            </div>
            <div class="doc-meta">
                <div class="doc-no">{{ $docNumber }}</div>
                <div class="doc-date">Dicetak: {{ $printedAt }}</div>
            </div>
        </div>

        <!-- Title Banner -->
        <div class="title-banner">
            <h1>
                @if($type === 'histori')
                    Laporan Histori Riwayat Transaksi
                @elseif($type === 'all')
                    Rekapitulasi Laporan Penjualan Lengkap
                @else
                    Laporan Rekapitulasi Penjualan Per Produk
                @endif
            </h1>
            <div class="period-text">
                Periode: {{ \Carbon\Carbon::parse($startDate)->format('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}
            </div>
        </div>

        <!-- Meta Information Stand -->
        <div class="meta-grid">
            <div class="meta-col">
                <p><span class="lbl">Nama Stand</span>:&nbsp;<span class="val">{{ $kantin->nama_kantin ?? 'Stand Kantin' }}</span></p>
                <p><span class="lbl">Pengelola Stand</span>:&nbsp;<span class="val">{{ auth()->user()->name ?? 'Pemilik Kantin' }}</span></p>
                <p><span class="lbl">Email Akun</span>:&nbsp;<span class="val">{{ auth()->user()->email ?? '-' }}</span></p>
            </div>
            <div class="meta-col">
                <p><span class="lbl">Rekening Pencairan</span>:&nbsp;<span class="val">{{ $rekening->bank_name ?? 'Bank BCA' }} - {{ $rekening->account_number ?? 'Belum diatur' }}</span></p>
                <p><span class="lbl">Atas Nama Rekening</span>:&nbsp;<span class="val">{{ $rekening->account_holder_name ?? auth()->user()->name }}</span></p>
                <p><span class="lbl">No. Telepon</span>:&nbsp;<span class="val">{{ auth()->user()->no_telp ?: '-' }}</span></p>
            </div>
        </div>

        <!-- Executive Summary Boxes -->
        <div class="summary-boxes">
            <div class="sum-box green">
                <div class="title">Total Pendapatan</div>
                <div class="num" style="color:#047857;">Rp {{ number_format($totalOmset, 0, ',', '.') }}</div>
            </div>
            <div class="sum-box blue">
                <div class="title">Transaksi Lunas</div>
                <div class="num">{{ number_format($totalSuccessCount) }} <span style="font-size:0.75rem; font-weight:500;">trx</span></div>
            </div>
            <div class="sum-box purple">
                <div class="title">Rata-rata Order</div>
                <div class="num">Rp {{ number_format($avgTransaction, 0, ',', '.') }}</div>
            </div>
            <div class="sum-box amber">
                <div class="title">Total Porsi Terjual</div>
                <div class="num">{{ number_format($totalItemsSold) }} <span style="font-size:0.75rem; font-weight:500;">item</span></div>
            </div>
        </div>

        <!-- BAGIAN 1: REKAPITULASI PRODUK (Hanya muncul jika type == 'produk' atau 'all') -->
        @if($type === 'produk' || $type === 'all')
        <div class="sub-heading">Rekapitulasi Penjualan Berdasarkan Produk</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 35px; text-align: center;">No</th>
                    <th>Nama Menu Produk</th>
                    <th style="width: 90px; text-align: center;">Kategori</th>
                    <th style="width: 100px; text-align: right;">Harga Satuan</th>
                    <th style="width: 90px; text-align: center;">Porsi Terjual</th>
                    <th style="width: 120px; text-align: right;">Subtotal Omset</th>
                    <th style="width: 70px; text-align: center;">Share (%)</th>
                </tr>
            </thead>
            <tbody>
                @php $rNum = 1; @endphp
                @forelse($productStats as $prod)
                <tr>
                    <td style="text-align: center; color: var(--gray-500);">{{ $rNum++ }}</td>
                    <td style="font-weight: 600;">{{ $prod['nama_menu'] }}</td>
                    <td style="text-align: center; text-transform: capitalize;">{{ $prod['kategori'] }}</td>
                    <td style="text-align: right;">Rp {{ number_format($prod['price'], 0, ',', '.') }}</td>
                    <td style="text-align: center; font-weight: 600;">{{ $prod['qty'] }}</td>
                    <td style="text-align: right; font-weight: 700;">Rp {{ number_format($prod['revenue'], 0, ',', '.') }}</td>
                    <td style="text-align: center; color: var(--gray-500);">
                        {{ $totalOmset > 0 ? round(($prod['revenue'] / $totalOmset) * 100, 1) : 0 }}%
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--gray-500); padding: 1.25rem;">
                        Tidak ada catatan penjualan menu pada periode ini.
                    </td>
                </tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="4" style="text-align: right;">TOTAL ITEM TERJUAL & OMSET:</td>
                    <td style="text-align: center;">{{ $totalItemsSold }}</td>
                    <td style="text-align: right;">Rp {{ number_format($totalOmset, 0, ',', '.') }}</td>
                    <td style="text-align: center;">100%</td>
                </tr>
            </tbody>
        </table>
        @endif

        <!-- BAGIAN 2: RINCIAN HISTORI TRANSAKSI (Hanya muncul jika type == 'histori' atau 'all') -->
        @if($type === 'histori' || $type === 'all')
        <div class="sub-heading" @if($type === 'all') style="margin-top: 2rem;" @endif>Rincian Riwayat Transaksi</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 30px; text-align: center;">No</th>
                    <th style="width: 110px;">Waktu</th>
                    <th style="width: 130px;">Kode Resi</th>
                    <th>Nama Pelanggan</th>
                    <th>Rincian Menu</th>
                    <th style="width: 95px; text-align: right;">Total (Rp)</th>
                    <th style="width: 70px; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @php $tNum = 1; @endphp
                @forelse($transactions as $trx)
                <tr>
                    <td style="text-align: center; color: var(--gray-500);">{{ $tNum++ }}</td>
                    <td style="font-family: 'JetBrains Mono', monospace; font-size: 0.72rem;">{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td style="font-family: 'JetBrains Mono', monospace; font-weight: 500; font-size: 0.72rem;">{{ $trx->transaction_code }}</td>
                    <td style="font-weight: 600;">{{ $trx->student->name ?? '-' }}</td>
                    <td style="font-size: 0.72rem;">
                        @if($trx->details->isNotEmpty())
                            @foreach($trx->details as $d)
                                <div>• {{ $d->menu->nama_menu ?? 'Item' }} (x{{ $d->qty }})</div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align: right; font-weight: 700;">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                    <td style="text-align: center;">
                        @if($trx->status === 'success')
                            <span class="badge-status success">Lunas</span>
                        @elseif($trx->status === 'pending')
                            <span class="badge-status pending">Pending</span>
                        @else
                            <span class="badge-status failed">Batal</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--gray-500); padding: 1.5rem;">
                        Tidak ada transaksi ditemukan pada periode tanggal ini.
                    </td>
                </tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="5" style="text-align: right;">TOTAL KESELURUHAN OMSET:</td>
                    <td style="text-align: right;">Rp {{ number_format($totalOmset, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        @endif



        <!-- Footer Note -->
        <div class="report-footer">
            <span>MyFin Biometric POS Platform</span>
            <span>Halaman 1 dari 1</span>
        </div>

    </div>

    <script>
        function downloadAsPdf() {
            const element = document.getElementById('printableReport');
            const typeLabel = "{{ $type === 'histori' ? 'Histori_Transaksi' : ($type === 'all' ? 'Laporan_Lengkap' : 'Rekap_Produk') }}";
            const opt = {
                margin:       [10, 10, 10, 10],
                filename:     `Laporan_${typeLabel}_{{ preg_replace("/[^A-Za-z0-9]/", "_", $kantin->nama_kantin ?? "Stand") }}_{{ $startDate }}_{{ $endDate }}.pdf`,
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            const btn = document.querySelector('.btn-download-pdf');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span>Mengunduh...</span>';
            btn.style.opacity = '0.7';

            html2pdf().set(opt).from(element).save().then(() => {
                btn.innerHTML = originalText;
                btn.style.opacity = '1';
            }).catch(err => {
                console.error(err);
                btn.innerHTML = originalText;
                btn.style.opacity = '1';
                window.print();
            });
        }
    </script>
</body>
</html>
