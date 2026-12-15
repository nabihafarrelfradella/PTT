<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Models\User;
use App\Services\SupabaseStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MigratePhotosToSupabase extends Command
{
    protected $signature = 'myfin:migrate-supabase';
    protected $description = 'Migrasi semua foto menu & foto profil yang sudah ada ke Supabase Storage (bucket Mobile Lanjut)';

    public function handle(): int
    {
        $this->info('=== Migrasi Foto Menu ke Supabase Storage ===');
        $menus = Menu::all();
        $menuSuccess = 0;

        foreach ($menus as $menu) {
            $current = $menu->foto_menu;
            if (!empty($current) && str_contains($current, 'supabase.co')) {
                $this->line("[SKIP] Menu #{$menu->id} ({$menu->nama_menu}) sudah di Supabase.");
                continue;
            }

            $bytes = null;
            $mime = 'image/jpeg';
            $ext = 'jpg';

            // 1. Cek file lokal di storage/app/public
            if (!empty($current) && !str_starts_with($current, 'http')) {
                $relPath = ltrim($current, '/');
                if (Storage::disk('public')->exists($relPath)) {
                    $bytes = Storage::disk('public')->get($relPath);
                    $ext = strtolower(pathinfo($relPath, PATHINFO_EXTENSION) ?: 'jpg');
                    $mime = $this->extToMime($ext);
                }
            }

            // 2. Jika belum ada file lokal, ambil dari foto_url (termasuk URL eksternal/fallback)
            if ($bytes === null) {
                $sourceUrl = $menu->foto_url;
                if (!empty($sourceUrl) && str_starts_with($sourceUrl, 'http')) {
                    try {
                        $resp = Http::timeout(15)->get($sourceUrl);
                        if ($resp->successful() && strlen($resp->body()) > 500) {
                            $bytes = $resp->body();
                            $ct = $resp->header('Content-Type');
                            if (str_contains((string) $ct, 'png')) {
                                $mime = 'image/png';
                                $ext = 'png';
                            } elseif (str_contains((string) $ct, 'webp')) {
                                $mime = 'image/webp';
                                $ext = 'webp';
                            }
                        }
                    } catch (\Throwable $e) {
                        $this->warn("[WARN] Gagal download foto untuk Menu #{$menu->id}: {$e->getMessage()}");
                    }
                }
            }

            if ($bytes === null) {
                $this->warn("[LEWATI] Menu #{$menu->id} ({$menu->nama_menu}) tidak memiliki file gambar valid.");
                continue;
            }

            $slug = Str::slug($menu->nama_menu ?: 'menu');
            $remotePath = "menus/menu_{$menu->id}_{$slug}.{$ext}";
            $publicUrl = SupabaseStorageService::uploadRawBytes($bytes, $mime, $remotePath);

            if ($publicUrl) {
                $menu->foto_menu = $publicUrl;
                $menu->save();
                $menuSuccess++;
                $this->info("[OK] Menu #{$menu->id} ({$menu->nama_menu}) -> {$publicUrl}");
            } else {
                $this->error("[GAGAL] Upload Menu #{$menu->id} ({$menu->nama_menu}) ke Supabase.");
            }
        }

        $this->info("\n=== Migrasi Foto Profil User ke Supabase Storage ===");
        $users = User::whereNotNull('photo')->where('photo', '!=', '')->get();
        $userSuccess = 0;

        foreach ($users as $user) {
            if (str_contains($user->photo, 'supabase.co')) {
                $this->line("[SKIP] User #{$user->id} ({$user->name}) sudah di Supabase.");
                continue;
            }

            $relPath = ltrim($user->photo, '/');
            if (!Storage::disk('public')->exists($relPath)) {
                $this->warn("[LEWATI] File profil User #{$user->id} ({$relPath}) tidak ditemukan di storage lokal.");
                continue;
            }

            $bytes = Storage::disk('public')->get($relPath);
            $ext = strtolower(pathinfo($relPath, PATHINFO_EXTENSION) ?: 'jpg');
            $mime = $this->extToMime($ext);
            $remotePath = "profiles/user_{$user->id}_" . Str::slug($user->name ?: 'user') . ".{$ext}";

            $publicUrl = SupabaseStorageService::uploadRawBytes($bytes, $mime, $remotePath);
            if ($publicUrl) {
                $user->photo = $publicUrl;
                $user->save();
                $userSuccess++;
                $this->info("[OK] User #{$user->id} ({$user->name}) -> {$publicUrl}");
            } else {
                $this->error("[GAGAL] Upload profil User #{$user->id} ({$user->name}) ke Supabase.");
            }
        }

        $this->info("\nSelesai! Total dimigrasi: {$menuSuccess} foto menu, {$userSuccess} foto profil.");
        return self::SUCCESS;
    }

    private function extToMime(string $ext): string
    {
        return match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }
}
