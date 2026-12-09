<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MediaSync extends Command
{
    protected $signature = 'media:sync
        {--from= : Folder that holds the existing "uploads" directory (default: public)}
        {--skip-existing : Skip files that already exist on the destination bucket}';

    protected $description = 'Copy existing images, videos, and chapter audio from public/uploads to the configured Laravel Cloud S3/R2 media disk';

    private const MIME_BY_EXT = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jfif' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'bmp' => 'image/bmp',
        'mp3' => 'audio/mpeg',
        'mpga' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'ogg' => 'audio/ogg',
        'aac' => 'audio/aac',
        'webm' => 'audio/webm',
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'm4v' => 'video/x-m4v',
        'pdf' => 'application/pdf',
    ];

    public function handle(): int
    {
        $diskName = (string) config('filesystems.media_disk', 'media');
        if ($diskName === 'media') {
            $this->info('MEDIA_DISK is the local "media" disk — files are already in public/uploads. Attach your Laravel Cloud bucket (or set MEDIA_DISK=s3) first.');

            return self::SUCCESS;
        }

        $base = rtrim((string) ($this->option('from') ?: public_path()), '/\\');
        $source = $base . DIRECTORY_SEPARATOR . 'uploads';
        if (! is_dir($source)) {
            $this->error("Folder not found: {$source}");

            return self::FAILURE;
        }

        $skipExisting = (bool) $this->option('skip-existing');
        $disk = media_disk();
        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        $this->info("Syncing [{$source}] -> disk [{$diskName}]" . ($skipExisting ? ' (skipping existing)' : '') . '...');

        foreach (File::allFiles($source) as $file) {
            $key = 'uploads/' . str_replace('\\', '/', $file->getRelativePathname());

            if ($skipExisting && $disk->exists($key)) {
                $skipped++;

                continue;
            }

            $ext = strtolower($file->getExtension());
            $mime = self::MIME_BY_EXT[$ext] ?? (@mime_content_type($file->getRealPath()) ?: 'application/octet-stream');

            $stream = fopen($file->getRealPath(), 'r');
            if (! is_resource($stream)) {
                $this->warn("  SKIP (unreadable): {$key}");
                $failed++;

                continue;
            }

            try {
                $ok = $disk->put($key, $stream, [
                    'visibility' => 'public',
                    'ContentType' => $mime,
                ]);
                if ($ok) {
                    $uploaded++;
                    $this->line("  OK  {$key} ({$mime})");
                } else {
                    $failed++;
                    $this->error("  ERR {$key}");
                }
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  ERR {$key}: {$e->getMessage()}");
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        $this->info("Done! Uploaded: {$uploaded}, Skipped: {$skipped}, Failed: {$failed} on disk [{$diskName}].");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
