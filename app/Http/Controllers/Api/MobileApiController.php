<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Kantin;
use App\Models\RekeningKantin;
use App\Models\DebitAccount;
use App\Models\Biometric;
use App\Models\Menu;
use App\Models\Transaction;
use App\Services\AesCryptoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class MobileApiController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $isEncrypted = (bool) $request->input('is_encrypted', false);
        $rawPassword = AesCryptoService::decryptIfNeeded($request->password, $isEncrypted);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($rawPassword, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.'
            ], 401);
        }

        $extra = [];
        if ($user->role === 'kantin') {
            $kantin = Kantin::where('user_id', $user->id)->first();
            $extra['kantin'] = $kantin;
        } elseif ($user->role === 'mahasiswa') {
            $extra['debit'] = DebitAccount::where('user_id', $user->id)->first();
            $extra['biometric'] = Biometric::where('user_id', $user->id)->first();
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'no_telp' => $user->no_telp,
                'role' => $user->role,
                'photo' => $user->photo,
            ],
            'extra' => $extra
        ]);
    }

    public function register(Request $request)
    {
        $isEncrypted = (bool) $request->input('is_encrypted', false);
        $rawPassword = AesCryptoService::decryptIfNeeded($request->input('password'), $isEncrypted);
        $request->merge(['password' => $rawPassword]);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'no_telp' => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
            'role' => 'required|in:kantin,mahasiswa',
        ]);

        $photoPath = null;
        if ($request->filled('photo_url')) {
            $photoPath = $request->input('photo_url');
        } elseif ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('photos', 'public');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'no_telp' => $request->no_telp,
            'password' => Hash::make($rawPassword),
            'role' => $request->role,
            'photo' => $photoPath,
        ]);

        if ($request->role === 'kantin') {
            $namaKantin = $request->input('nama_kantin', 'Stand ' . $request->name);
            $noStand = $request->input('no_stand', 'Stand #01');
            Kantin::create([
                'user_id' => $user->id,
                'nama_kantin' => $namaKantin,
                'no_stand' => $noStand,
                'status_verifikasi' => 'pending',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil! Silakan masuk.',
            'user' => $user
        ]);
    }

    public function adminKantinList()
    {
        $kantins = Kantin::with(['user', 'rekening'])->get();
        return response()->json([
            'success' => true,
            'data' => $kantins
        ]);
    }

    public function adminApproveKantin($id)
    {
        $kantin = Kantin::findOrFail($id);
        $kantin->status_verifikasi = 'approved';
        $kantin->save();

        return response()->json([
            'success' => true,
            'message' => 'Stand kantin ' . $kantin->nama_kantin . ' berhasil disetujui (Approved)!'
        ]);
    }

    public function adminMahasiswaList()
    {
        $mahasiswas = User::where('role', 'mahasiswa')
            ->with(['debitAccount', 'biometric'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $mahasiswas
        ]);
    }

    public function adminResetBio($userId)
    {
        Biometric::where('user_id', $userId)->delete();
        return response()->json([
            'success' => true,
            'message' => 'Data sidik jari biometrik berhasil direset.'
        ]);
    }

    public function adminDeleteKantin($id)
    {
        $kantin = Kantin::findOrFail($id);
        DB::transaction(function () use ($kantin) {
            $userId = $kantin->user_id;
            RekeningKantin::where('kantin_id', $kantin->id)->delete();
            Menu::where('kantin_id', $kantin->id)->delete();
            $kantin->delete();
            if ($userId) {
                User::where('id', $userId)->where('role', '!=', 'admin')->delete();
            }
        });
        return response()->json([
            'success' => true,
            'message' => 'Akun dan stand kantin berhasil dihapus.'
        ]);
    }

    public function adminDeleteMahasiswa($userId)
    {
        $user = User::where('id', $userId)->where('role', 'mahasiswa')->firstOrFail();
        DB::transaction(function () use ($user) {
            Biometric::where('user_id', $user->id)->delete();
            DebitAccount::where('user_id', $user->id)->delete();
            Transaction::where('student_id', $user->id)->update(['student_id' => null]);
            $user->delete();
        });
        return response()->json([
            'success' => true,
            'message' => 'Akun mahasiswa berhasil dihapus.'
        ]);
    }

    public function kantinDashboard(Request $request)
    {
        $userId = $request->input('user_id');
        $kantin = Kantin::with('user')->where('user_id', $userId)->first();

        if (!$kantin) {
            return response()->json([
                'success' => false,
                'message' => 'Data stand kantin tidak ditemukan.'
            ], 404);
        }

        $todayStr = now()->toDateString();

        // Metrik total all-time (kompatibilitas)
        $totalRevenue = Transaction::where('kantin_id', $kantin->id)
            ->where('status', 'success')
            ->sum('total_amount');

        $totalTransactions = Transaction::where('kantin_id', $kantin->id)
            ->where('status', 'success')
            ->count();

        // 1. KPI Metrik Per Hari Ini (identik dengan web KantinController::dashboard)
        $omsetToday = (int) Transaction::where('kantin_id', $kantin->id)
            ->where('status', 'success')
            ->whereDate('created_at', $todayStr)
            ->sum('total_amount');

        $trxTodayCount = (int) Transaction::where('kantin_id', $kantin->id)
            ->where('status', 'success')
            ->whereDate('created_at', $todayStr)
            ->count();

        $itemsSoldToday = (int) DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->where('transactions.kantin_id', $kantin->id)
            ->where('transactions.status', 'success')
            ->whereDate('transactions.created_at', $todayStr)
            ->sum('transaction_details.qty');

        $avgOrderToday = $trxTodayCount > 0 ? (int) ($omsetToday / $trxTodayCount) : 0;

        // 2. Tren Penjualan 7 Hari Terakhir
        $chartLabels = [];
        $chartRevenue = [];
        $chartTrxCount = [];
        for ($i = 6; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $dStr = $dt->toDateString();
            $chartLabels[] = $dt->format('d M');

            $dayQuery = Transaction::where('kantin_id', $kantin->id)
                ->where('status', 'success')
                ->whereDate('created_at', $dStr);

            $chartRevenue[] = (int) $dayQuery->sum('total_amount');
            $chartTrxCount[] = (int) $dayQuery->count();
        }

        // 3. Menu Terlaris Hari Ini
        $topMenusToday = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('menus', 'transaction_details.menu_id', '=', 'menus.id')
            ->where('transactions.kantin_id', $kantin->id)
            ->where('transactions.status', 'success')
            ->whereDate('transactions.created_at', $todayStr)
            ->select('menus.nama_menu', DB::raw('SUM(transaction_details.qty) as total_qty'))
            ->groupBy('menus.id', 'menus.nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        // 4. 5 Transaksi Terakhir
        $recentTransactions = Transaction::where('kantin_id', $kantin->id)
            ->with(['student', 'details.menu'])
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'success' => true,
            'kantin' => $kantin,
            'summary' => [
                'total_revenue' => (int) $totalRevenue,
                'total_transactions' => $totalTransactions,
                'status_verifikasi' => $kantin->status_verifikasi,
                'omset_today' => $omsetToday,
                'trx_today_count' => $trxTodayCount,
                'items_sold_today' => $itemsSoldToday,
                'avg_order_today' => $avgOrderToday,
            ],
            'chart_7days' => [
                'labels' => $chartLabels,
                'revenue' => $chartRevenue,
                'trx_count' => $chartTrxCount,
            ],
            'top_menus_today' => $topMenusToday,
            'recent_transactions' => $recentTransactions
        ]);
    }

    public function kantinHistori(Request $request)
    {
        $userId = $request->input('user_id');
        $kantin = Kantin::where('user_id', $userId)->first();
        if (!$kantin) {
            return response()->json(['success' => false, 'message' => 'Kantin tidak ditemukan.'], 404);
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status', 'all');

        $query = Transaction::where('kantin_id', $kantin->id)
            ->with(['student', 'details.menu'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status === 'failed') {
            $query->whereIn('status', ['failed', 'cancelled']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->get();
        $totalOmset = (int) $transactions->where('status', 'success')->sum('total_amount');
        $totalSuccessCount = $transactions->where('status', 'success')->count();

        return response()->json([
            'success' => true,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
            'total_omset' => $totalOmset,
            'total_success_count' => $totalSuccessCount,
            'data' => $transactions
        ]);
    }

    public function kantinLaporan(Request $request)
    {
        $userId = $request->input('user_id');
        $kantin = Kantin::where('user_id', $userId)->first();
        if (!$kantin) {
            return response()->json(['success' => false, 'message' => 'Kantin tidak ditemukan.'], 404);
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status', 'all');

        $query = Transaction::where('kantin_id', $kantin->id)
            ->with(['student', 'details.menu'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status === 'failed') {
            $query->whereIn('status', ['failed', 'cancelled']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->get();
        $successTrx = $transactions->where('status', 'success');
        $totalOmset = (int) $successTrx->sum('total_amount');
        $totalSuccessCount = $successTrx->count();
        $totalPendingCount = $transactions->where('status', 'pending')->count();
        $totalFailedCount = $transactions->whereIn('status', ['failed', 'cancelled'])->count();
        $avgTransaction = $totalSuccessCount > 0 ? (int) round($totalOmset / $totalSuccessCount) : 0;

        $productStats = [];
        $totalItemsSold = 0;
        foreach ($successTrx as $trx) {
            foreach ($trx->details as $d) {
                $menuId = $d->menu_id;
                $menuName = $d->menu->nama_menu ?? ('Menu #' . $menuId);
                $category = $d->menu->kategori ?? 'makanan';
                if (!isset($productStats[$menuId])) {
                    $productStats[$menuId] = [
                        'nama_menu' => $menuName,
                        'kategori' => $category,
                        'price' => (int) $d->price,
                        'qty' => 0,
                        'revenue' => 0,
                    ];
                }
                $productStats[$menuId]['qty'] += (int) $d->qty;
                $productStats[$menuId]['revenue'] += (int) ($d->price * $d->qty);
                $totalItemsSold += (int) $d->qty;
            }
        }

        uasort($productStats, function ($a, $b) {
            return $b['qty'] <=> $a['qty'];
        });

        return response()->json([
            'success' => true,
            'kantin' => $kantin,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
            'summary' => [
                'total_omset' => $totalOmset,
                'total_success_count' => $totalSuccessCount,
                'total_pending_count' => $totalPendingCount,
                'total_failed_count' => $totalFailedCount,
                'avg_transaction' => $avgTransaction,
                'total_items_sold' => $totalItemsSold,
            ],
            'product_stats' => array_values($productStats),
            'transactions' => $transactions
        ]);
    }

    public function kantinMenuList(Request $request)
    {
        $userId = $request->input('user_id');
        $kantin = Kantin::where('user_id', $userId)->first();
        $kantinId = $kantin ? $kantin->id : 0;

        $menus = Menu::where('kantin_id', $kantinId)->get();

        return response()->json([
            'success' => true,
            'data' => $menus
        ]);
    }

    public function kantinStoreMenu(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'nama_menu' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'kategori' => 'nullable|in:makanan,minuman',
        ]);

        $kantin = Kantin::where('user_id', $request->user_id)->first();
        if (!$kantin) {
            return response()->json(['success' => false, 'message' => 'Kantin tidak ditemukan.'], 404);
        }

        $data = [
            'kantin_id' => $kantin->id,
            'nama_menu' => $request->nama_menu,
            'kategori' => $request->kategori ?? 'makanan',
            'harga' => $request->harga,
            'stock' => $request->stock,
        ];

        // Prioritaskan foto_url dari Supabase Storage
        if ($request->filled('foto_url')) {
            $data['foto_menu'] = $request->foto_url;
        } elseif ($request->hasFile('foto_menu')) {
            $data['foto_menu'] = $request->file('foto_menu')->store('menu_photos', 'public');
        } elseif ($request->filled('foto_base64')) {
            $base64 = $request->foto_base64;
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64 = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png', 'webp'])) {
                    $type = 'jpg';
                }
            } else {
                $type = 'jpg';
            }
            $base64Data = base64_decode($base64);
            if ($base64Data !== false) {
                $fileName = 'menu_photos/menu_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $type;
                \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $base64Data);
                $data['foto_menu'] = $fileName;
            }
        }

        $menu = Menu::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Menu baru berhasil ditambahkan!',
            'data' => $menu
        ]);
    }

    public function kantinUpdateMenu(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $data = [
            'nama_menu' => $request->input('nama_menu', $menu->nama_menu),
            'kategori' => $request->input('kategori', $menu->kategori),
            'harga' => $request->input('harga', $menu->harga),
            'stock' => $request->input('stock', $menu->stock),
        ];

        // Prioritaskan foto_url dari Supabase Storage
        if ($request->filled('foto_url')) {
            $data['foto_menu'] = $request->foto_url;
        } elseif ($request->hasFile('foto_menu')) {
            $data['foto_menu'] = $request->file('foto_menu')->store('menu_photos', 'public');
        } elseif ($request->filled('foto_base64')) {
            $base64 = $request->foto_base64;
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64 = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png', 'webp'])) {
                    $type = 'jpg';
                }
            } else {
                $type = 'jpg';
            }
            $base64Data = base64_decode($base64);
            if ($base64Data !== false) {
                $fileName = 'menu_photos/menu_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $type;
                \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $base64Data);
                $data['foto_menu'] = $fileName;
            }
        }

        $menu->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil diperbarui!',
            'data' => $menu
        ]);
    }

    public function kantinDeleteMenu($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil dihapus.'
        ]);
    }

    public function kantinGetRekening(Request $request)
    {
        $userId = $request->input('user_id');
        $kantin = Kantin::where('user_id', $userId)->first();
        $rekening = RekeningKantin::where('kantin_id', $kantin ? $kantin->id : 0)->first();

        $rekeningArr = null;
        if ($rekening) {
            $rekeningArr = $rekening->toArray();
            $rekeningArr['account_number_encrypted'] = AesCryptoService::encrypt($rekening->account_number);
            $rekeningArr['account_holder_encrypted'] = AesCryptoService::encrypt($rekening->account_holder_name);
        }

        return response()->json([
            'success' => true,
            'kantin' => $kantin,
            'rekening' => $rekeningArr
        ]);
    }

    public function kantinStoreRekening(Request $request)
    {
        $isEncrypted = (bool) $request->input('is_encrypted', false);
        $rawAccNumber = AesCryptoService::decryptIfNeeded($request->input('account_number'), $isEncrypted);
        $rawHolderName = AesCryptoService::decryptIfNeeded($request->input('account_holder_name'), $isEncrypted);

        $request->merge([
            'account_number' => $rawAccNumber,
            'account_holder_name' => $rawHolderName,
        ]);

        $request->validate([
            'user_id' => 'required',
            'bank_name' => 'required|string',
            'account_number' => 'required|string',
            'account_holder_name' => 'required|string',
        ]);

        $kantin = Kantin::where('user_id', $request->user_id)->first();
        if (!$kantin) {
            return response()->json(['success' => false, 'message' => 'Kantin tidak ditemukan.'], 404);
        }

        $rekening = RekeningKantin::updateOrCreate(
            ['kantin_id' => $kantin->id],
            [
                'bank_name' => $request->bank_name,
                'account_number' => $rawAccNumber,
                'account_holder_name' => $rawHolderName,
            ]
        );

        $rekeningArr = $rekening->toArray();
        $rekeningArr['account_number_encrypted'] = AesCryptoService::encrypt($rekening->account_number);
        $rekeningArr['account_holder_encrypted'] = AesCryptoService::encrypt($rekening->account_holder_name);

        return response()->json([
            'success' => true,
            'message' => 'Rekening pencairan berhasil disimpan (terenkripsi AES-256)!',
            'data' => $rekeningArr
        ]);
    }

    public function mahasiswaDashboard(Request $request)
    {
        $userId = $request->input('user_id');
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User tidak ditemukan.'], 404);
        }

        $debit = DebitAccount::where('user_id', $userId)->first();
        $biometric = Biometric::where('user_id', $userId)->first();
        $recentTransactions = Transaction::where('student_id', $userId)
            ->with(['kantin', 'details.menu'])
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'success' => true,
            'user' => $user,
            'debit' => $debit,
            'biometric' => $biometric,
            'recent_transactions' => $recentTransactions
        ]);
    }

    public function mahasiswaStorePembayaran(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'bank_name' => 'required|string',
        ]);

        $isEncrypted = (bool) $request->input('is_encrypted', false);
        $rawCardInput = AesCryptoService::decryptIfNeeded($request->input('card_number', ''), $isEncrypted);
        $cardNumber = preg_replace('/\D/', '', $rawCardInput ?? '');
        $maskedCard = AesCryptoService::decryptIfNeeded($request->input('card_token_masked'), $isEncrypted);

        if (!empty($cardNumber)) {
            $prefix = substr($cardNumber, 0, 4);
            $suffix = substr($cardNumber, -4);
            $maskedCard = $prefix . ' ' . substr($cardNumber, 4, 2) . '** **** ' . $suffix;
        }

        if (empty($maskedCard)) {
            $maskedCard = '4811 11** **** ' . rand(1000, 9999);
        }

        $cardToken = 'tok_midtrans_' . strtolower(str_replace(' ', '', $request->bank_name)) . '_' . Str::random(12);

        $debit = DebitAccount::updateOrCreate(
            ['user_id' => $request->user_id],
            [
                'bank_name' => $request->bank_name,
                'card_token_masked' => $maskedCard,
                'card_token' => $cardToken,
                'is_active' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kartu Debit ' . $request->bank_name . ' berhasil ditautkan!',
            'data' => $debit
        ]);
    }

    public function mahasiswaStoreBiometric(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
        ]);

        $user = User::find($request->user_id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Mahasiswa tidak ditemukan'], 404);
        }

        $action = $request->input('action');

        // 1. ACTION: start_enrollment (Memicu ESP32 menyalakan sensor scanner)
        if ($action === 'start_enrollment') {
            $biometric = Biometric::where('user_id', $user->id)->first();
            if ($biometric && $biometric->fingerprint_id > 0) {
                $targetSlot = $biometric->fingerprint_id;
            } else {
                $usedSlots = Biometric::pluck('fingerprint_id')->toArray();
                $targetSlot = 1;
                while (in_array($targetSlot, $usedSlots) && $targetSlot <= 127) {
                    $targetSlot++;
                }
                if ($targetSlot > 127) {
                    return response()->json([
                        'success' => false,
                        'is_full' => true,
                        'message' => 'Kapasitas slot sensor pemindai telah penuh (Maksimal 127 pengguna).'
                    ], 400);
                }
            }

            $sessionData = [
                'status' => 'waiting_device',
                'user_id' => $user->id,
                'name' => $user->name,
                'slot_id' => $targetSlot,
                'created_at' => now()->timestamp,
            ];

            Cache::put('biometric_enroll_session', $sessionData, 120);

            return response()->json([
                'success' => true,
                'status' => 'waiting_device',
                'slot_id' => $targetSlot,
                'message' => 'Silakan tempelkan jari Anda pada sensor scanner alat kasir.',
                'session' => $sessionData,
            ]);
        }

        // 2. ACTION: check_status (Polling status pendaftaran dari Android)
        if ($action === 'check_status') {
            $session = Cache::get('biometric_enroll_session');
            $biometric = Biometric::where('user_id', $user->id)->first();

            if ($session) {
                if ($session['status'] === 'success') {
                    return response()->json([
                        'success' => true,
                        'status' => 'success',
                        'biometric_enrolled' => true,
                        'fingerprint_id' => $session['slot_id'] ?? ($biometric->fingerprint_id ?? 1),
                        'message' => 'Sidik jari berhasil direkam dan aktif!'
                    ]);
                }

                if ($session['status'] === 'duplicate') {
                    return response()->json([
                        'success' => false,
                        'status' => 'failed',
                        'is_duplicate' => true,
                        'message' => $session['message'] ?? 'Sidik jari ini sudah terdaftar pada akun lain!'
                    ]);
                }

                if ($session['status'] === 'scanning') {
                    $isSecond = ($session['step'] ?? '') === 'step2_wait';
                    return response()->json([
                        'success' => true,
                        'status' => $isSecond ? 'waiting_finger_2' : 'scanning',
                        'step' => $session['step'] ?? 'step1_wait',
                        'attempt' => $session['attempt'] ?? 1,
                        'message' => $isSecond ? 'Tempelkan jari sekali lagi untuk konfirmasi' : 'Sensor sedang membaca sidik jari...'
                    ]);
                }

                if ($session['status'] === 'failed') {
                    return response()->json([
                        'success' => false,
                        'status' => 'failed',
                        'message' => $session['message'] ?? 'Perekaman sidik jari gagal atau timeout.'
                    ]);
                }
            }

            if ($biometric) {
                return response()->json([
                    'success' => true,
                    'status' => 'success',
                    'biometric_enrolled' => true,
                    'fingerprint_id' => $biometric->fingerprint_id,
                    'message' => 'Sidik jari aktif'
                ]);
            }

            return response()->json([
                'success' => true,
                'status' => 'waiting_device',
                'biometric_enrolled' => false,
                'message' => 'Menunggu pemindai...'
            ]);
        }

        // 3. Fallback: Direct fingerprint_id store
        if ($request->filled('fingerprint_id')) {
            $bio = Biometric::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'fingerprint_id' => $request->fingerprint_id,
                    'fingerprint_hash' => 'FP-' . $request->fingerprint_id . '-' . strtoupper(Str::random(8)),
                    'registered_at' => now(),
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Sidik jari AS608 (Slot #' . $request->fingerprint_id . ') berhasil didaftarkan!',
                'data' => $bio
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Parameter tidak valid. Gunakan action=start_enrollment atau action=check_status.'
        ], 400);
    }

    public function mahasiswaRiwayat(Request $request)
    {
        $userId = $request->input('user_id');
        $transactions = Transaction::where('student_id', $userId)
            ->with(['kantin', 'details.menu'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $transactions
        ]);
    }
}