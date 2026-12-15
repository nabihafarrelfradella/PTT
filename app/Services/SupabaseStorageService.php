<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SupabaseStorageService
{
    private const SUPABASE_URL = 'https://fsocbyvbzvvjdbtuhcfm.supabase.co';
    private const SUPABASE_KEY = 'sb_publishable_l8whAkx9zuD2jDMoY70GnQ_ddaY9XGv';
    private const BUCKET_NAME = 'Mobile Lanjut';

    /**
     * Upload file gambar ke Supabase Storage dan kembalikan Public URL.
     * Jika gagal (misal tidak ada internet), fallback ke local storage Laravel.
     */
    public static function uploadFile(UploadedFile $file, string $folder = 'menus', string $fallbackFolder = 'menu_photos'): string
    {
        try {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $ext = 'jpg';
            }

            $fileName = $folder . '/' . $folder . '_' . time() . '_' . Str::random(8) . '.' . $ext;
            $bucketEncoded = rawurlencode(self::BUCKET_NAME);
            $uploadUrl = self::SUPABASE_URL . "/storage/v1/object/{$bucketEncoded}/{$fileName}";

            $mime = $file->getMimeType() ?: 'image/jpeg';
            $bytes = file_get_contents($file->getRealPath());

            $response = Http::timeout(15)
                ->withHeaders([
                    'apikey' => self::SUPABASE_KEY,
                    'Authorization' => 'Bearer ' . self::SUPABASE_KEY,
                    'x-upsert' => 'true',
                ])
                ->withBody($bytes, $mime)
                ->post($uploadUrl);

            if ($response->successful()) {
                return self::SUPABASE_URL . "/storage/v1/object/public/{$bucketEncoded}/{$fileName}";
            }

            Log::warning('Supabase upload failed, falling back to local storage', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Supabase upload exception: ' . $e->getMessage());
        }

        return $file->store($fallbackFolder, 'public');
    }

    /**
     * Upload raw image bytes ke Supabase Storage (dipakai untuk migrasi foto eksisting).
     */
    public static function uploadRawBytes(string $bytes, string $mime, string $remotePath): ?string
    {
        try {
            $bucketEncoded = rawurlencode(self::BUCKET_NAME);
            $uploadUrl = self::SUPABASE_URL . "/storage/v1/object/{$bucketEncoded}/{$remotePath}";

            $response = Http::timeout(20)
                ->withHeaders([
                    'apikey' => self::SUPABASE_KEY,
                    'Authorization' => 'Bearer ' . self::SUPABASE_KEY,
                    'x-upsert' => 'true',
                ])
                ->withBody($bytes, $mime)
                ->post($uploadUrl);

            if ($response->successful()) {
                return self::SUPABASE_URL . "/storage/v1/object/public/{$bucketEncoded}/{$remotePath}";
            }

            Log::warning('Supabase raw upload failed', [
                'path' => $remotePath,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Supabase raw upload exception: ' . $e->getMessage());
        }

        return null;
    }
}
