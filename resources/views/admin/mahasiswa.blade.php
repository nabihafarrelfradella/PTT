<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFin Admin - Data Pelanggan</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.styles')
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <img src="/logo.png" alt="MyFin" onerror="this.onerror=null; this.src='https://via.placeholder.com/80x40?text=MyFin';">
            <span>Admin</span>
        </div>
        <a href="/admin/kantin" class="nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>Approval Kantin</span>
        </a>
        <a href="/admin/mahasiswa" class="nav-item active">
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
            <h1>Manajemen Data Pelanggan</h1>
            <div class="user-info">
                <span style="font-size: 0.9rem; font-weight: 500;">{{ auth()->user()->name }}</span>
                <div class="avatar">
                    @if(auth()->user()->photo)
                        <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}">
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
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Pelanggan</th>
                            <th>Email</th>
                            <th>Rekening Debit</th>
                            <th>Status Biometrik</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mahasiswas as $mhs)
                        <tr>
                            <td>
                                @if($mhs->photo)
                                    <img src="{{ $mhs->photo_url }}" class="photo-preview">
                                @else
                                    <div style="width:50px;height:50px;border-radius:8px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;color:var(--text-muted);">{{ strtoupper(substr($mhs->name, 0, 1)) }}</div>
                                @endif
                            </td>
                            <td>{{ $mhs->name }}</td>
                            <td>
                                <div>{{ $mhs->email }}</div>
                                @if($mhs->no_telp)
                                    <div style="font-size:0.78rem; color:var(--text-muted);">{{ $mhs->no_telp }}</div>
                                @endif
                            </td>
                            <td>
                                @if($mhs->debitAccount)
                                    {{ $mhs->debitAccount->bank_name }} ({{ $mhs->debitAccount->card_token_masked }})
                                @else
                                    <span style="color:var(--text-muted); font-style:italic;">Belum diatur</span>
                                @endif
                            </td>
                            <td>
                                @if($mhs->biometric)
                                    <span class="status-badge active">Terdaftar</span>
                                @else
                                    <span class="status-badge warning">Belum</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:nowrap;">
                                    @if($mhs->biometric)
                                        <form method="POST" action="/admin/mahasiswa/{{ $mhs->id }}/reset-bio" style="display:inline; margin:0;" data-confirm-title="Reset Sidik Jari" data-confirm="Reset data sidik jari pelanggan ini? Pelanggan perlu mendaftarkan ulang sidik jarinya." data-confirm-btn="Ya, Reset" data-confirm-tone="neutral">
                                            @csrf
                                            <button type="submit" class="btn btn-outline btn-sm" style="height:34px; padding:0 0.85rem; font-size:0.82rem; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;">Reset Sidik Jari</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="/admin/mahasiswa/{{ $mhs->id }}" style="display:inline; margin:0;" data-confirm-title="Hapus Akun Pelanggan" data-confirm="Yakin ingin menghapus akun pelanggan ini? Data akun akan dihapus permanen." data-confirm-btn="Hapus Akun">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="height:34px; padding:0 0.85rem; font-size:0.82rem; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; background:#fef2f2; color:#dc2626; border:1px solid #fecaca;">Hapus Akun</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding: 2rem;">Belum ada pelanggan terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @include('partials.confirm_modal')
</body>
</html>
