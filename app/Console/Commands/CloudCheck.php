<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CloudCheck extends Command
{
    protected $signature = 'cloud:check';

    protected $description = 'Verify Laravel Cloud readiness: Database, Cache (Valkey/Redis), and Object Storage Bucket write/URL/delete round-trip';

    public function handle(): int
    {
        $allOk = true;
        $this->info('=== Nahau Africa — Laravel Cloud Health Check ===');
        $this->line('APP_ENV: ' . config('app.env') . ' | APP_URL: ' . config('app.url'));

        // 1. Database check
        try {
            $pdo = DB::connection()->getPdo();
            $dbName = DB::connection()->getDatabaseName();
            $this->info("[OK] Database connected ({$dbName})");
        } catch (\Throwable $e) {
            $allOk = false;
            $this->error('[FAIL] Database: ' . $e->getMessage());
        }

        // 2. Cache check (Valkey / Redis / Database)
        $cacheStore = (string) config('cache.default');
        try {
            $k = 'nahau_cloud_check_' . time();
            Cache::put($k, 'ok', 15);
            $val = Cache::get($k);
            Cache::forget($k);
            if ($val === 'ok') {
                $this->info("[OK] Cache store [{$cacheStore}] read/write succeeded");
            } else {
                $allOk = false;
                $this->error("[FAIL] Cache store [{$cacheStore}] returned unexpected value");
            }
        } catch (\Throwable $e) {
            $allOk = false;
            $this->error("[FAIL] Cache store [{$cacheStore}]: " . $e->getMessage());
        }

        // 3. Object Storage Bucket / Media Disk check
        $defaultDisk = (string) config('filesystems.default');
        $mediaDiskName = (string) config('filesystems.media_disk', 'media');
        $diskCfg = (array) config("filesystems.disks.{$mediaDiskName}", []);
        $driver = (string) ($diskCfg['driver'] ?? 'unknown');
        $bucket = (string) ($diskCfg['bucket'] ?? '(local)');
        $this->line("Default Disk: {$defaultDisk} | Media Disk: {$mediaDiskName} (driver={$driver}, bucket={$bucket})");

        try {
            $probeKey = 'uploads/_cloud_check_' . uniqid() . '.txt';
            $written = media_put_bytes($probeKey, 'nahau-cloud-ok', 'text/plain');
            $exists = $written && media_exists($probeKey);
            $url = media_url($probeKey);
            $deleted = media_delete($probeKey);

            if ($written && $exists && $deleted) {
                $this->info("[OK] Media disk [{$mediaDiskName}] write/read/delete succeeded");
                $this->line("     Sample public URL: {$url}");
            } else {
                $allOk = false;
                $this->error("[FAIL] Media disk [{$mediaDiskName}] round-trip incomplete (written=" . ($written ? 'yes' : 'no') . ', exists=' . ($exists ? 'yes' : 'no') . ', deleted=' . ($deleted ? 'yes' : 'no') . ')');
            }
        } catch (\Throwable $e) {
            $allOk = false;
            $this->error("[FAIL] Media disk [{$mediaDiskName}]: " . $e->getMessage());
        }

        return $allOk ? self::SUCCESS : self::FAILURE;
    }
}
