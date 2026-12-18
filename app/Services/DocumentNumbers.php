<?php

namespace App\Services;

use App\Models\AppState;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Firebase\FirebaseClient;

/**
 * 8-digit document numbers that never repeat across phones and need no network:
 *
 *     1 03 00021  ->  type 1 (receipt voucher) · phone code 03 · 21st voucher made on that phone
 *
 * Types: 1 = receipt voucher, 2 = invoice, 3 = expense.
 * Each phone gets its 2-digit code once from Firebase (an atomic counter) on its first sync after
 * this version. Until then new documents wait without a number and get one right after.
 */
class DocumentNumbers
{
    public const VOUCHER = 1;

    public const INVOICE = 2;

    public const EXPENSE = 3;

    public const CODE_KEY = 'device.code';

    public const COUNTER_DOC = 'meta/deviceCodes';

    public function __construct(protected FirebaseClient $firebase) {}

    public static function deviceCode(): ?int
    {
        $code = AppState::get(self::CODE_KEY);

        return is_numeric($code) ? (int) $code : null;
    }

    /** The next number of this type for this phone, or null while the phone has no code yet. */
    public static function next(int $type): ?string
    {
        $code = static::deviceCode();
        if ($code === null) {
            return null;
        }
        $key = 'seq.'.$type;
        $seq = ((int) AppState::get($key, 0)) + 1;
        AppState::put($key, $seq);

        return $type.str_pad((string) $code, 2, '0', STR_PAD_LEFT).str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    /** Ask Firebase for this phone's code (once). Throws Firebase/Offline exceptions to the caller. */
    public function ensureDeviceCode(string $token): ?int
    {
        if (($code = static::deviceCode()) !== null) {
            return $code;
        }

        // Merge-write with an atomic increment: creates the counter document the first time.
        $result = $this->firebase->commit([[
            'update' => ['name' => $this->firebase->documentName(self::COUNTER_DOC), 'fields' => new \stdClass],
            'updateMask' => ['fieldPaths' => []],
            'updateTransforms' => [['fieldPath' => 'last', 'increment' => ['integerValue' => '1']]],
        ]], $token);

        $value = $result['writeResults'][0]['transformResults'][0]['integerValue'] ?? null;
        if (! is_numeric($value) || (int) $value < 1 || (int) $value > 99) {
            \Illuminate\Support\Facades\Log::error('[numbers] could not get a phone code', ['value' => $value]);

            return null;
        }

        AppState::put(self::CODE_KEY, (int) $value);
        $this->numberWaitingDocuments();

        return (int) $value;
    }

    /** Give numbers to documents that were made on this phone before it had a code. */
    public function numberWaitingDocuments(): int
    {
        $count = 0;
        foreach ([[Payment::class, self::VOUCHER], [Invoice::class, self::INVOICE], [Expense::class, self::EXPENSE]] as [$model, $type]) {
            foreach ($model::query()->whereNull('number')->where('sync_status', 'pending')->orderBy('created_at')->get() as $doc) {
                if ($number = static::next($type)) {
                    $doc->forceFill(['number' => $number])->save();
                    $count++;
                }
            }
        }

        return $count;
    }
}
