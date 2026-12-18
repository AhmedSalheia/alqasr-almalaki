<?php

namespace App\Livewire\Admin;

use App\Support\Tafqeet;
use Livewire\Component;

/**
 * Proof of concept for PDF and Excel exports on the phone (admins only):
 * shows what the phone's PHP supports and exports sample documents.
 */
class ExportLab extends Component
{
    public const EXTENSIONS = ['mbstring', 'zlib', 'zip', 'gd', 'xml', 'xmlwriter', 'dom', 'fileinfo', 'iconv', 'intl', 'bcmath', 'openssl', 'sqlite3', 'pdo_sqlite', 'curl', 'sodium'];

    public static function diagnostics(): array
    {
        $dir = storage_path('app/exports');
        @mkdir($dir, 0775, true);

        $internal = function_exists('nativephp_call') && (new \ReflectionFunction('nativephp_call'))->isInternal();

        return [
            // Where this PHP runs: inside the app on the phone, or on the computer during native:jump.
            'runtime' => $internal ? 'phone' : (getenv('JUMP_BRIDGE_PORT') !== false ? 'jump' : 'browser'),
            'os' => PHP_OS_FAMILY,
            'php' => PHP_VERSION,
            'extensions' => collect(static::EXTENSIONS)->mapWithKeys(fn ($e) => [$e => extension_loaded($e)])->all(),
            'memory_limit' => ini_get('memory_limit'),
            'post_max_size' => ini_get('post_max_size'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'writable' => is_writable($dir),
        ];
    }

    public static function sampleVoucher(): array
    {
        return [
            'number' => '10300021', 'date' => '01/08/2026', 'from' => 'مديرية التربية والتعليم شرق خانيونس',
            'amount' => 1500, 'method' => 'cash', 'for' => 'سداداً لقيمة فاتورة خدمات استضافة وتنظيم فعالية بتاريخ 01/08/2026',
            'booking' => 'فعالية · 01/08/2026 · فاتورة 20300009', 'total' => 1500, 'paidBefore' => 0, 'recorder' => 'أحمد (موظف الاستقبال)',
        ];
    }

    public static function sampleInvoice(): array
    {
        return [
            'number' => '20300009', 'date' => '01/08/2026', 'to' => 'مديرية التربية والتعليم شرق خانيونس',
            'booking' => 'فعالية · السبت 01/08/2026 · 10:00 صباحاً',
            'items' => [['تقديم خدمات استضافة وتنظيم فعالية بتاريخ 01/08/2026', 1500]],
            'discount' => 0, 'paid' => 1500, 'vouchers' => ['10300021'],
        ];
    }

    public function render()
    {
        return view('livewire.admin.export-lab', [
            'diag' => static::diagnostics(),
            'voucher' => static::sampleVoucher(),
            'invoice' => static::sampleInvoice(),
            'words' => collect([1, 2, 15, 99, 250, 1500, 2500.5, 13250, 1000000])->mapWithKeys(fn ($n) => [(string) $n => Tafqeet::shekels($n)]),
        ])->title('تجربة تصدير PDF و Excel');
    }
}
