<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Menu;
use App\Models\Kantin;
use App\Models\RekeningKantin;
use App\Models\Transaction;
use App\Services\SupabaseStorageService;

class KantinController extends Controller
{
    // Dashboard Kantin (Dengan Metrik & Data Grafik Analytics)
    // Dashboard Kantin (Fokus Metrik Per Hari Ini & Menu Terlaris Hari Ini)
    public function dashboard()
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        if (!$kantin) {
            $kantin = Kantin::first();
        }

        $kantinId = $kantin->id ?? 0;
        $todayStr = now()->toDateString();

        // 1. KPI Metrik Per Hari Ini
        $omsetToday = Transaction::where('kantin_id', $kantinId)
            ->where('status', 'success')
            ->whereDate('created_at', $todayStr)
            ->sum('total_amount');

        $trxTodayCount = Transaction::where('kantin_id', $kantinId)
            ->where('status', 'success')
            ->whereDate('created_at', $todayStr)
            ->count();

        $itemsSoldToday = (int) DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->where('transactions.kantin_id', $kantinId)
            ->where('transactions.status', 'success')
            ->whereDate('transactions.created_at', $todayStr)
            ->sum('transaction_details.qty');

        $avgOrderToday = $trxTodayCount > 0 ? (int) ($omsetToday / $trxTodayCount) : 0;

        // 2. Data Grafik 1: Tren Penjualan 7 Hari Terakhir
        $chartLabels = [];
        $chartRevenue = [];
        $chartTrxCount = [];

        for ($i = 6; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $dStr = $dt->toDateString();
            $chartLabels[] = $dt->translatedFormat('d M');

            $daySuccessQuery = Transaction::where('kantin_id', $kantinId)
                ->where('status', 'success')
                ->whereDate('created_at', $dStr);

            $chartRevenue[] = (int) $daySuccessQuery->sum('total_amount');
            $chartTrxCount[] = (int) $daySuccessQuery->count();
        }

        // 3. Data Grafik 2: Menu Terlaris HARI INI
        $topMenusToday = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('menus', 'transaction_details.menu_id', '=', 'menus.id')
            ->where('transactions.kantin_id', $kantinId)
            ->where('transactions.status', 'success')
            ->whereDate('transactions.created_at', $todayStr)
            ->select('menus.nama_menu', DB::raw('SUM(transaction_details.qty) as total_qty'))
            ->groupBy('menus.id', 'menus.nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        $topMenuLabels = $topMenusToday->pluck('nama_menu')->toArray();
        $topMenuData = $topMenusToday->pluck('total_qty')->map(function ($val) { return (int) $val; })->toArray();

        // 4. Transaksi Terakhir (CUKUP 5 SAJA)
        $transactions = Transaction::where('kantin_id', $kantinId)
            ->with(['student', 'details.menu'])
            ->latest()
            ->take(5)
            ->get();

        return view('kantin.dashboard', compact(
            'kantin',
            'omsetToday',
            'trxTodayCount',
            'itemsSoldToday',
            'avgOrderToday',
            'chartLabels',
            'chartRevenue',
            'chartTrxCount',
            'topMenuLabels',
            'topMenuData',
            'transactions'
        ));
    }

    // Manajemen Menu
    public function menu()
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        $menus = Menu::where('kantin_id', $kantin->id ?? 0)->get();
        return view('kantin.menu', compact('kantin', 'menus'));
    }

    // Simpan menu baru
    public function storeMenu(Request $request)
    {
        $request->validate([
            'nama_menu' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'kategori' => 'nullable|in:makanan,minuman',
            'foto_menu' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $kantin = Kantin::where('user_id', auth()->id())->first();

        $data = [
            'kantin_id' => $kantin->id,
            'nama_menu' => $request->nama_menu,
            'kategori' => $request->kategori ?? 'makanan',
            'harga' => $request->harga,
            'stock' => $request->stock,
        ];

        if ($request->hasFile('foto_menu')) {
            $data['foto_menu'] = SupabaseStorageService::uploadFile($request->file('foto_menu'), 'menus', 'menu_photos');
        }

        Menu::create($data);

        return back()->with('success', 'Menu berhasil ditambahkan!');
    }

    // Update menu
    public function updateMenu(Request $request, $id)
    {
        $request->validate([
            'nama_menu' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'kategori' => 'nullable|in:makanan,minuman',
            'foto_menu' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu = Menu::findOrFail($id);
        $data = $request->only('nama_menu', 'harga', 'stock', 'kategori');

        if ($request->hasFile('foto_menu')) {
            $data['foto_menu'] = SupabaseStorageService::uploadFile($request->file('foto_menu'), 'menus', 'menu_photos');
        }

        $menu->update($data);
        return back()->with('success', 'Menu berhasil diperbarui!');
    }

    // Hapus menu
    public function deleteMenu($id)
    {
        Menu::findOrFail($id)->delete();
        return back()->with('success', 'Menu berhasil dihapus!');
    }

    // Rekening Pencairan
    public function rekening()
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        $rekening = RekeningKantin::where('kantin_id', $kantin->id ?? 0)->first();
        return view('kantin.rekening', compact('kantin', 'rekening'));
    }

    // Simpan/update rekening
    public function storeRekening(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string',
            'account_number' => 'required|string',
            'account_holder_name' => 'required|string',
        ]);

        $kantin = Kantin::where('user_id', auth()->id())->first();

        RekeningKantin::updateOrCreate(
            ['kantin_id' => $kantin->id],
            [
                'bank_name' => $request->bank_name,
                'account_number' => $request->account_number,
                'account_holder_name' => $request->account_holder_name,
            ]
        );

        return back()->with('success', 'Data rekening berhasil disimpan!');
    }

    // Rekap Laporan Penjualan (Halaman Web)
    
    // Halaman Khusus Histori Transaksi (Lengkap dengan Filter & Cetak PDF)
    public function histori(Request $request)
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        if (!$kantin) {
            $kantin = Kantin::first();
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status', 'all');

        $query = Transaction::where('kantin_id', $kantin->id ?? 0)
            ->with(['student', 'details.menu'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->get();
        $totalOmset = $transactions->where('status', 'success')->sum('total_amount');
        $totalSuccessCount = $transactions->where('status', 'success')->count();

        return view('kantin.histori', compact(
            'kantin',
            'transactions',
            'startDate',
            'endDate',
            'status',
            'totalOmset',
            'totalSuccessCount'
        ));
    }

    public function laporan(Request $request)
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        if (!$kantin) {
            $kantin = Kantin::first();
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status', 'all');

        $query = Transaction::where('kantin_id', $kantin->id ?? 0)
            ->with(['student', 'details.menu'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->get();

        // Metrik Statistik
        $successTrx = $transactions->where('status', 'success');
        $totalOmset = $successTrx->sum('total_amount');
        $totalSuccessCount = $successTrx->count();
        $totalPendingCount = $transactions->where('status', 'pending')->count();
        $totalFailedCount = $transactions->whereIn('status', ['failed', 'cancelled'])->count();
        $avgTransaction = $totalSuccessCount > 0 ? round($totalOmset / $totalSuccessCount) : 0;

        // Breakdown Per Produk / Menu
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

        $rekening = RekeningKantin::where('kantin_id', $kantin->id ?? 0)->first();

        return view('kantin.laporan', compact(
            'kantin',
            'rekening',
            'transactions',
            'totalOmset',
            'totalSuccessCount',
            'totalPendingCount',
            'totalFailedCount',
            'avgTransaction',
            'totalItemsSold',
            'productStats',
            'startDate',
            'endDate',
            'status'
        ));
    }

    // Cetak Laporan PDF / Print View (Mendukung type: 'produk', 'histori', 'all')
    public function cetakLaporan(Request $request)
    {
        $kantin = Kantin::where('user_id', auth()->id())->first();
        if (!$kantin) {
            $kantin = Kantin::first();
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status', 'all');
        $type = $request->input('type', 'produk'); // 'produk', 'histori', 'all'

        $query = Transaction::where('kantin_id', $kantin->id ?? 0)
            ->with(['student', 'details.menu'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->latest()->get();

        $successTrx = $transactions->where('status', 'success');
        $totalOmset = $successTrx->sum('total_amount');
        $totalSuccessCount = $successTrx->count();
        $totalPendingCount = $transactions->where('status', 'pending')->count();
        $totalFailedCount = $transactions->whereIn('status', ['failed', 'cancelled'])->count();
        $avgTransaction = $totalSuccessCount > 0 ? round($totalOmset / $totalSuccessCount) : 0;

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

        $rekening = RekeningKantin::where('kantin_id', $kantin->id ?? 0)->first();
        $docNumber = 'MYFIN/REP/' . date('Ymd') . '/' . sprintf('%03d', $kantin->id ?? 1);
        $printedAt = now()->translatedFormat('d F Y, H:i') . ' WIB';

        return view('kantin.cetak_laporan', compact(
            'kantin',
            'rekening',
            'transactions',
            'totalOmset',
            'totalSuccessCount',
            'totalPendingCount',
            'totalFailedCount',
            'avgTransaction',
            'totalItemsSold',
            'productStats',
            'startDate',
            'endDate',
            'status',
            'docNumber',
            'printedAt',
            'type'
        ));
    }
}
