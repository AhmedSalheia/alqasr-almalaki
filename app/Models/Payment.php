<?php

namespace App\Models;

use App\Models\Concerns\Syncs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payment on a reservation = a receipt voucher (سند قبض). Never deleted, only cancelled.
 *
 * @property string $id
 * @property string|null $number
 * @property string|null $event_id
 * @property Carbon $date
 * @property float $amount
 * @property string $method cash|bank
 * @property string $payer
 * @property string|null $description
 * @property bool $cancelled
 */
class Payment extends Model implements Syncs
{
    use HasUuids;

    public const SYNCED = 'synced';

    public const PENDING = 'pending';

    public const METHODS = ['cash', 'bank'];

    protected $fillable = [
        'id', 'number', 'event_id', 'date', 'amount', 'method', 'payer', 'description',
        'created_by', 'created_by_name', 'cancelled', 'cancel_reason', 'cancelled_by_name', 'cancelled_at',
        'sync_status', 'remote_updated_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'cancelled' => 'boolean'];
    }

    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::createFromFormat('!Y-m-d', substr((string) $value, 0, 10)) : null,
            set: fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr((string) $value, 0, 10),
        );
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('cancelled', false);
    }

    public static function collection(): string
    {
        return 'payments';
    }

    public function toFirestoreFields(): array
    {
        return [
            'number' => $this->number ? ['stringValue' => $this->number] : ['nullValue' => null],
            'eventId' => $this->event_id ? ['stringValue' => $this->event_id] : ['nullValue' => null],
            'date' => ['stringValue' => $this->date->format('Y-m-d')],
            'amount' => ['doubleValue' => (float) $this->amount],
            'method' => ['stringValue' => (string) $this->method],
            'payer' => ['stringValue' => (string) $this->payer],
            'description' => ['stringValue' => (string) $this->description],
            'createdBy' => ['stringValue' => (string) $this->created_by],
            'createdByName' => ['stringValue' => (string) $this->created_by_name],
            'cancelled' => ['booleanValue' => (bool) $this->cancelled],
            'cancelReason' => ['stringValue' => (string) $this->cancel_reason],
            'cancelledByName' => ['stringValue' => (string) $this->cancelled_by_name],
            'cancelledAt' => ['stringValue' => (string) $this->cancelled_at],
        ];
    }

    public static function attributesFromFirestore(array $data): array
    {
        return [
            'number' => ($data['number'] ?? null) ?: null,
            'event_id' => ($data['eventId'] ?? null) ?: null,
            'date' => (string) ($data['date'] ?? now()->toDateString()),
            'amount' => (float) ($data['amount'] ?? 0),
            'method' => in_array($data['method'] ?? '', self::METHODS, true) ? $data['method'] : 'cash',
            'payer' => (string) ($data['payer'] ?? ''),
            'description' => ($data['description'] ?? null) ?: null,
            'created_by' => ($data['createdBy'] ?? null) ?: null,
            'created_by_name' => ($data['createdByName'] ?? null) ?: null,
            'cancelled' => (bool) ($data['cancelled'] ?? false),
            'cancel_reason' => ($data['cancelReason'] ?? null) ?: null,
            'cancelled_by_name' => ($data['cancelledByName'] ?? null) ?: null,
            'cancelled_at' => ($data['cancelledAt'] ?? null) ?: null,
        ];
    }
}
