<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kantin;
use App\Models\RekeningKantin;
use App\Models\User;
use App\Models\DebitAccount;
use App\Models\Biometric;
use App\Models\Menu;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    private function guard()
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403);
        }
    }

    // Halaman Approval Kantin
    public function kantinApproval()
    {
        $this->guard();
        $kantins = Kantin::with('user', 'rekening')->get();
        return view('admin.kantin', compact('kantins'));
    }

    // Halaman Data Mahasiswa
    public function mahasiswaData()
    {
        $this->guard();
        $mahasiswas = User::where('role', 'mahasiswa')
            ->with('debitAccount', 'biometric')
            ->get();
        return view('admin.mahasiswa', compact('mahasiswas'));
    }

    // Approve kantin
    public function approveKantin($id)
    {
        $this->guard();
        $kantin = Kantin::findOrFail($id);
        $kantin->status_verifikasi = 'approved';
        $kantin->save();
        return back()->with('success', 'Stand berhasil diverifikasi!');
    }

    // Hapus akun & stand kantin
    public function deleteKantin($id)
    {
        $this->guard();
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
        return back()->with('success', 'Akun dan stand kantin berhasil dihapus.');
    }

    // Reset biometrik pelanggan
    public function resetBiometric($userId)
    {
        $this->guard();
        Biometric::where('user_id', $userId)->delete();
        return back()->with('success', 'Data sidik jari berhasil di-reset.');
    }

    // Hapus akun pelanggan
    public function deleteMahasiswa($userId)
    {
        $this->guard();
        $user = User::where('id', $userId)->where('role', 'mahasiswa')->firstOrFail();
        DB::transaction(function () use ($user) {
            Biometric::where('user_id', $user->id)->delete();
            DebitAccount::where('user_id', $user->id)->delete();
            Transaction::where('student_id', $user->id)->update(['student_id' => null]);
            $user->delete();
        });
        return back()->with('success', 'Akun pelanggan berhasil dihapus.');
    }
}
