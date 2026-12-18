<?php

namespace App\Support\Export;

use Alqasr\GallerySaver\Gallery;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Hands a finished export (PDF / Excel) to the user:
 * on the phone it is saved to Downloads ("save") or opened in the share sheet ("share");
 * in a normal browser it comes back as a download link.
 */
class Deliver
{
    public const MIME = [
        'pdf' => 'application/pdf',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public static function dir(): string
    {
        $dir = storage_path('app/exports');
        File::ensureDirectoryExists($dir);
        // keep only the latest few exports
        foreach (collect(File::files($dir))->sortByDesc(fn ($f) => $f->getMTime())->slice(20) as $old) {
            File::delete($old->getPathname());
        }

        return $dir;
    }

    /** Store the bytes and deliver them. @return array<string, mixed> JSON for the front end */
    public static function bytes(string $bytes, string $fileName, string $action, string $shareTitle = ''): array
    {
        $fileName = static::safeName($fileName);
        $path = static::dir().DIRECTORY_SEPARATOR.$fileName;
        File::put($path, $bytes);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = static::MIME[$ext] ?? 'application/octet-stream';
        Log::info('[export] stored', ['file' => $fileName, 'bytes' => strlen($bytes), 'action' => $action]);

        if (! Gallery::onDevice()) {
            return ['ok' => true, 'mode' => 'browser', 'file' => $fileName,
                'url' => URL::temporarySignedRoute('exports.download', now()->addMinutes(10), ['file' => $fileName])];
        }

        if ($action === 'save') {
            $result = Gallery::saveFile($path, $fileName, $mime);
            if ($result['success'] ?? false) {
                return ['ok' => true, 'mode' => 'saved', 'file' => $fileName];
            }
            Log::warning('[export] save failed, opening share sheet', $result);
        }

        return static::share($path, $shareTitle ?: $fileName)
            ? ['ok' => true, 'mode' => 'share', 'file' => $fileName]
            : ['ok' => false, 'stage' => 'share', 'message' => 'share sheet failed'];
    }

    protected static function share(string $path, string $title): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }
        $raw = nativephp_call('Share.File', json_encode(['title' => $title, 'message' => $title, 'filePath' => $path]));
        Log::info('[export] Share.File raw', ['raw' => $raw]);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $data = is_array($decoded) ? ($decoded['data'] ?? $decoded) : [];

        return empty($data['error']) && (($decoded['status'] ?? 'success') !== 'error');
    }

    public static function safeName(string $name): string
    {
        $name = preg_replace('/[^\p{L}\p{N}._-]+/u', '-', $name) ?: 'export';

        return trim($name, '-');
    }
}
