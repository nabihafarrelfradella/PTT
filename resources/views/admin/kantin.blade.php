<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFin Admin - Manajemen Kantin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.styles')
    <style>
        .kantin-table th, .kantin-table td {
            padding: 0.75rem 0.75rem;
            font-size: 0.85rem;
        }
        .kantin-table .col-telp {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <img src="/logo.png" alt="MyFin" onerror="this.onerror=null; this.src='https://via.placeholder.com/80x40?text=MyFin';">
            <span>Admin</span>
        </div>
        <a href="/admin/kantin" class="nav-item active">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>Approval Kantin</span>
        </a>
        <a href="/admin/mahasiswa" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
            <span>Data Pelanggan</span>
        </a>
        <div class="nav-logout">
            <form method="POST" action="/logout">@csrf
                <button type="submit"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg><span>Logout</span></button>
            </form>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Manajemen & Approval Kantin</h1>
            <div class="user-info">
                <span style="font-size: 0.9rem; font-weight: 500;">{{ auth()->user()->name }}</span>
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
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-container">
                <table class="kantin-table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Stand</th>
                            <th>Pemilik</th>
                            <th>No. Telp</th>
                            <th>Lokasi</th>
                            <th>Rekening</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kantins as $kantin)
                        <tr>
                            <td>
                                @if($kantin->user->photo)
                                    <img src="{{ $kantin->user->photo_url }}" class="photo-preview">
                                @else
                                    <div style="width:44px;height:44px;border-radius:8px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;color:var(--text-muted);">{{ strtoupper(substr($kantin->user->name, 0, 1)) }}</div>
                                @endif
                            </td>
                            <td>{{ $kantin->nama_kantin }}</td>
                            <td>{{ $kantin->user->name }}</td>
                            <td class="col-telp">{{ $kantin->user->no_telp ?: '-' }}</td>
                            <td>{{ $kantin->no_stand }}</td>
                            <td>
                                @if($kantin->rekening)
                                    {{ $kantin->rekening->bank_name }} - {{ $kantin->rekening->account_number }}
                                @else
                                    <span style="color:var(--text-muted); font-style:italic;">Belum diatur</span>
                                @endif
                            </td>
                            <td>
                                @if($kantin->status_verifikasi === 'approved')
                                    <span class="status-badge active">Terverifikasi</span>
                                @elseif($kantin->status_verifikasi === 'pending')
                                    <span class="status-badge pending">Pending</span>
                                @else
                                    <span class="status-badge danger">Ditolak</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:nowrap;">
                                    @if($kantin->status_verifikasi === 'pending')
                                        <form method="POST" action="/admin/kantin/{{ $kantin->id }}/approve" style="display:inline; margin:0;">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm" style="height:34px; min-width:96px; padding:0 0.85rem; font-size:0.82rem; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; border:1px solid transparent;">Approve</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="/admin/kantin/{{ $kantin->id }}" style="display:inline; margin:0;" data-confirm-title="Hapus Akun Kantin" data-confirm="Yakin ingin menghapus akun dan stand kantin ini? Data yang dihapus tidak dapat dikembalikan." data-confirm-btn="Hapus Akun">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="height:34px; min-width:96px; padding:0 0.85rem; font-size:0.82rem; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; background:#fef2f2; color:#dc2626; border:1px solid #fecaca;">Hapus Akun</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" style="text-align:center; color:var(--text-muted); padding: 2rem;">Belum ada kantin terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @include('partials.confirm_modal')
</body>
</html>
