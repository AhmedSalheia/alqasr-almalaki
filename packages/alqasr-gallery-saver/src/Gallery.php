<?php

namespace Alqasr\GallerySaver;

class Gallery
{
    /**
     * Copy an image file into the phone's gallery (Pictures/<album>).
     *
     * @return array{success:bool, uri?:string, error?:string}
     */
    public static function saveImage(string $path, ?string $name = null, string $album = 'Alqasr Almalaky'): array
    {
        return static::call('Gallery.SaveImage', ['path' => $path, 'name' => $name ?? basename($path), 'album' => $album]);
    }

    /**
     * Copy any file (PDF, Excel…) into the phone's Downloads/<album> folder.
     *
     * @return array{success:bool, uri?:string, error?:string}
     */
    public static function saveFile(string $path, ?string $name = null, string $mime = 'application/octet-stream', string $album = 'Alqasr Almalaky'): array
    {
        return static::call('Gallery.SaveFile', ['path' => $path, 'name' => $name ?? basename($path), 'mime' => $mime, 'album' => $album]);
    }

    public static function onDevice(): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }
        // On the phone nativephp_call() is NativePHP's C extension (an internal function);
        // on a dev machine it is a PHP polyfill that only works during `native:jump`.
        return (new \ReflectionFunction('nativephp_call'))->isInternal() || getenv('JUMP_BRIDGE_PORT') !== false;
    }

    /**
     * True only inside our own app build. The Jump app (php artisan native:jump) is NativePHP's
     * ready-made app: it does not contain this plugin, so Gallery.* calls cannot work there.
     */
    public static function available(): bool
    {
        return function_exists('nativephp_call') && (new \ReflectionFunction('nativephp_call'))->isInternal();
    }

    /** @return array{success:bool, uri?:string, error?:string} */
    protected static function call(string $method, array $params): array
    {
        if (! static::available()) {
            return ['success' => false, 'error' => static::onDevice() ? 'not available in Jump (needs the app build)' : 'not running on a device'];
        }

        $result = nativephp_call($method, json_encode($params));

        \Illuminate\Support\Facades\Log::info('[gallery] '.$method.' raw', ['raw' => $result]);
        $decoded = is_string($result) ? json_decode($result, true) : null;
        if (! is_array($decoded)) {
            return ['success' => false, 'error' => 'no response'];
        }

        // Bridge responses may be wrapped in a "data" envelope.
        $data = $decoded['data'] ?? $decoded;

        return [
            'success' => (bool) ($data['success'] ?? false),
            'uri' => $data['uri'] ?? null,
            'error' => $data['error'] ?? ($decoded['message'] ?? null),
        ];
    }
}
