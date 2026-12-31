<?php

//create function for breaking news

use Illuminate\Support\Facades\DB;
use \App\Models\Theme;
use \App\Models\News;
use \App\Models\Photogallery;
use \App\Models\Newscategory;
use \App\Models\Settings;
use \App\Models\Seooptimization;
use App\Models\Socialshare;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Media (uploaded files) helpers
|--------------------------------------------------------------------------
| Uploaded files are stored on the disk named by config('filesystems.media_disk')
| ("media" = the local public/ folder, or an S3 / Laravel Cloud bucket).
| For backward compatibility the database keeps the legacy value format
| "public/uploads/images/..." - these helpers translate it to a disk key.
*/
function media_key($path)
{
    if (!is_string($path) || $path === '') {
        return '';
    }
    $path = str_replace('\\', '/', $path);
    // absolute destination folders such as /var/www/project/public/uploads/x/
    if (($pos = strpos($path, '/public/uploads/')) !== false) {
        $path = substr($path, $pos + 8);
    }
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'public/')) {
        $path = substr($path, 7);
    }
    return $path;
}
function media_disk_name(): string
{
    $configured = (string) config('filesystems.media_disk', 'media');
    $disks = (array) config('filesystems.disks', []);

    // 1. If an explicit non-'media' disk is configured and valid (either non-s3 or s3 with a bucket), use it.
    if ($configured !== '' && $configured !== 'media' && isset($disks[$configured])) {
        $cfg = (array) $disks[$configured];
        if (($cfg['driver'] ?? null) !== 's3' || ! empty($cfg['bucket'])) {
            return $configured;
        }
    }

    // 2. Check Laravel's default disk (Laravel Cloud's CloudBootstrapper sets filesystems.default to the attached bucket, e.g. 'public' or 's3').
    $default = (string) config('filesystems.default', 'local');
    if (isset($disks[$default]) && ($disks[$default]['driver'] ?? null) === 's3' && ! empty($disks[$default]['bucket'])) {
        return $default;
    }

    // 3. Scan configured disks for any attached S3/R2 bucket with a valid bucket name.
    foreach ($disks as $name => $cfg) {
        if (is_array($cfg) && ($cfg['driver'] ?? null) === 's3' && ! empty($cfg['bucket'])) {
            return (string) $name;
        }
    }

    // 4. Local development fallback (public/uploads/...).
    return 'media';
}
function media_disk()
{
    return Storage::disk(media_disk_name());
}
function media_url($path)
{
    if (empty($path) || !is_string($path)) {
        return '';
    }
    // Strip stale local dev origins (e.g. http://127.0.0.1:4040/uploads/...) so cloud bucket serves them properly
    if (preg_match('#^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/(?:public/)?(uploads/.+)$#i', $path, $lm)) {
        $path = $lm[1];
    } elseif (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }
    $key = media_key($path);
    if (media_disk_name() === 'media') {
        return asset($key);
    }
    return media_disk()->url($key);
}
function media_rewrite_html(?string $html): string
{
    if ($html === null || $html === '' || stripos($html, '<img') === false) {
        return (string) $html;
    }

    return (string) preg_replace_callback(
        '/(<img\b[^>]*?\bsrc\s*=\s*)(["\'])([^"\']+)\2/i',
        static function (array $m): string {
            $src = trim($m[3]);
            if ($src === '' || str_starts_with($src, 'data:')) {
                return $m[0];
            }
            if (preg_match('~^(?:https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/|/(?:public/)?|(?:public/)?)?(uploads/[^\s"\'?#]+)(.*)$~i', $src, $um)) {
                $rewritten = media_url($um[1]) . ($um[2] ?? '');

                return $m[1] . $m[2] . htmlspecialchars($rewritten, ENT_QUOTES, 'UTF-8') . $m[2];
            }
            $appUrl = rtrim((string) config('app.url', ''), '/');
            if ($appUrl !== '' && str_starts_with($src, $appUrl . '/uploads/')) {
                $rel = ltrim(substr($src, strlen($appUrl)), '/');
                $parts = explode('?', $rel, 2);
                $rewritten = media_url($parts[0]) . (isset($parts[1]) ? '?' . $parts[1] : '');

                return $m[1] . $m[2] . htmlspecialchars($rewritten, ENT_QUOTES, 'UTF-8') . $m[2];
            }

            return $m[0];
        },
        $html
    );
}
function media_exists($path)
{
    $key = media_key($path);
    return $key !== '' && media_disk()->exists($key);
}
function media_delete($path)
{
    $key = media_key($path);
    $deleted = false;
    if ($key !== '' && media_disk()->exists($key)) {
        $deleted = (bool) media_disk()->delete($key);
    }
    if ($key !== '' && media_disk_name() !== 'media') {
        $local = public_path($key);
        if (is_file($local)) {
            @unlink($local);
        }
    }
    return $deleted;
}
function media_put_bytes(string $path, string $contents, string $contentType = 'application/octet-stream'): bool
{
    $key = media_key($path);
    if ($key === '') {
        return false;
    }
    $options = ['visibility' => 'public'];
    if ($contentType !== '') {
        $options['ContentType'] = $contentType;
    }
    return (bool) media_disk()->put($key, $contents, $options);
}
function media_put_audio($file, string $directory, string $fileName): bool
{
    $allowedExt = ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'webm', 'mpga'];
    $ext = strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION));
    $mimeMap = [
        'mp3' => 'audio/mpeg',
        'mpga' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'ogg' => 'audio/ogg',
        'aac' => 'audio/aac',
        'webm' => 'audio/webm',
    ];
    if (!in_array($ext, $allowedExt, true)) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'audio_file' => 'Unsupported audio format. Please upload MP3, WAV, M4A, OGG, AAC, or WebM.',
        ]);
    }
    $contentType = $mimeMap[$ext] ?? ($file->getMimeType() ?: 'audio/mpeg');
    $key = trim(media_key(rtrim($directory, '/\\') . '/'), '/') . '/' . $fileName;
    $stream = fopen($file->getRealPath(), 'r');
    $saved = media_disk()->put($key, $stream, [
        'visibility' => 'public',
        'ContentType' => $contentType,
    ]);
    if (is_resource($stream)) {
        fclose($stream);
    }
    return (bool) $saved;
}
function media_put($file, $directory, $fileName)
{
    // Only images and videos may be uploaded (blocks .php, .html and other executable files).
    $allowedExt = ['jpg','jpeg','jfif','png','gif','webp','avif','svg','bmp','ico','mp4','webm','ogg','mov','m4v'];
    $ext = strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION));
    $mime = (string) $file->getMimeType();
    if (!in_array($ext, $allowedExt, true) || !(str_starts_with($mime, 'image/') || str_starts_with($mime, 'video/'))) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'image' => 'This file type is not allowed. Please upload an image or a video.',
        ]);
    }
    if ($ext === 'svg') {
        $svgContent = @file_get_contents($file->getRealPath());
        if ($svgContent && preg_match('/<script|javascript:|onload|onerror|<foreignObject|<iframe|<embed/i', $svgContent)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => 'SVG file contains insecure script or event handlers.',
            ]);
        }
    }
    $key = trim(media_key(rtrim($directory, '/\\') . '/'), '/') . '/' . $fileName;
    $stream = fopen($file->getRealPath(), 'r');
    $saved = media_disk()->put($key, $stream, [
        'visibility' => 'public',
        'ContentType' => $mime ?: 'application/octet-stream',
    ]);
    if (is_resource($stream)) {
        fclose($stream);
    }
    return $saved;
}
function imageUpload($image, $imageDirectory, $existFileUrl=null,$name=null)
{
    if ($image)
    {
        if ($existFileUrl) {
            media_delete($existFileUrl);
        }
        $fileName = $name.'.'.$image->getClientOriginalExtension();
        media_put($image, $imageDirectory, $fileName);
        $fileUrl = $imageDirectory.$fileName;
    } else {
        if (isset($existFileUrl))
        {
            $fileUrl = $existFileUrl;
        } else {
            $fileUrl = '';
        }
    }
    return $fileUrl;
}
function breakingnews(){
    $breakingnews = News::join('newssubcategories','news.subcategory_id','=','newssubcategories.id')
        ->join('newscategories','newssubcategories.category_id','=','newscategories.id')
        ->select('news.id','news.title','news.created_at','newscategories.name as news_category','newscategories.slug as news_categoryslug')
        ->where('news.breaking_news',1)
        ->where('news.status',1)
        ->latest()
        ->get();
    return $breakingnews;
}
function popularsnews(){
    $popularsnews = News::join('newssubcategories','news.subcategory_id','=','newssubcategories.id')
        ->join('newscategories','newssubcategories.category_id','=','newscategories.id')
        ->join('users','news.reporter_id','=','users.id')
        ->select('news.id','news.title','news.image','news.date','newscategories.name as news_category','newscategories.slug as news_categoryslug',DB::raw("CONCAT(users.first_name,' ',users.last_name) AS reporter_name"))
        ->where('news.status',1)
        ->orderByDesc('news.viewers')
        ->limit(3)
        ->get();
    return $popularsnews;
}
function newscategories(){
    $newscategories = Newscategory::where('type','news')
        ->orderBy('id')
        ->get();
    return $newscategories ;
}
function photogalleries(){
    $photogalleries = Photogallery::where('status',1)
        ->select('id','image')
        ->orderByDesc('id')
        ->limit(6)
        ->get();
    return $photogalleries ;
}
function settings(){
    // Empty model fallback keeps pages working on a database without settings rows.
    static $memo = null; // one query per request, cached 5 min across requests
    if ($memo !== null) {
        return $memo;
    }
    if (app()->runningUnitTests()) {
        return $memo = (Settings::first() ?? new Settings());
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_settings', 300, static fn () => Settings::first() ?? new Settings());
}
function seooptimization(){
    static $memo = null;
    return $memo ??= (Seooptimization::first() ?? new Seooptimization());
}
function advertisement() {
    static $memo = null;
    return $memo ??= (\App\Models\Advertisement::latest()->first() ?? new \App\Models\Advertisement());
}
function googleanalytics() {
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    if (app()->runningUnitTests()) {
        return $memo = \App\Models\Googleanalytic::latest()->get();
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_ga', 300, static fn () => \App\Models\Googleanalytic::latest()->get());
}
function home() {
    $home = Newscategory::where('type','home')->value('name');
    return $home ;
}
function contactus() {
    $contactus = Newscategory::where('type','contact')->value('name');
    return $contactus ;
}
function socials(){
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    if (app()->runningUnitTests()) {
        return $memo = Socialshare::take(5)->get();
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_socials', 300, static fn () => Socialshare::take(5)->get());
}
function headers(){
    static $memo = false;
    if ($memo !== false) {
        return $memo;
    }
    if (app()->runningUnitTests()) {
        return $memo = \App\Models\Header::where('status',1)->where('is_active',1)->first();
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_header', 300, static fn () => \App\Models\Header::where('status',1)->where('is_active',1)->first());
}
function menu(){
    static $memo = false;
    if ($memo !== false) {
        return $memo;
    }
    return $memo = \App\Models\Menu::where('status',1)->where('is_active',1)->first();
}
function footer(){
    static $memo = false;
    if ($memo !== false) {
        return $memo;
    }
    if (app()->runningUnitTests()) {
        return $memo = \App\Models\Footer::where('status',1)->where('is_active',1)->first();
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_footer', 300, static fn () => \App\Models\Footer::where('status',1)->where('is_active',1)->first());
}
function companies(){
    static $memo = null;
    return $memo ??= (\App\Models\Company::where('status',1)->first() ?? new \App\Models\Company());
}
function themeActivation(){
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    $resolve = static function () {
        $activeTheme = \App\Nahau\SchemaCache::hasTable('themes') ? Theme::where('is_active',1)->first() : null;
        return $activeTheme ?? (new Theme())->forceFill(['page_slug' => 'home_1']);
    };
    if (app()->runningUnitTests()) {
        return $memo = $resolve();
    }
    return $memo = \Illuminate\Support\Facades\Cache::remember('nh_chrome_theme', 300, $resolve);
}
