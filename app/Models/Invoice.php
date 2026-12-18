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
 * An invoice (فاتورة, no tax) for a reservation. Lines and amounts are frozen when issued.
 *
 * @property string $id
 * @property string|null $number
 * @property string|null $event_id
 * @property Carbon $date
 * @property string $to_name
 * @property array<int, array{description:string, amount:float}> $items
 * @property float $subtotal
 * @property float $discount
 * @property float $total
 * @property bool $cancelled
 */
class Invoice extends Model implements Syncs
{
    use HasUuids;

    public const SYNCED = 'synced';

    public const PENDING = 'pending';

    protected $fillable = [
        'id', 'number', 'event_id', 'date', 'to_name', 'items', 'subtotal', 'discount', 'total',
        'created_by', 'created_by_name', 'cancelled', 'cancel_reason', 'cancelled_by_name', 'cancelled_at',
        'sync_status', 'remote_updated_at',
    ];

    protected function casts(): array
    {
        return ['items' => 'array', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2', 'cancelled' => 'boolean'];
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
        return 'invoices';
    }

    public function toFirestoreFields(): array
    {
        $items = array_map(fn ($i) => ['mapValue' => ['fields' => [
            'description' => ['stringValue' => (string) ($i['description'] ?? '')],
            'amount' => ['doubleValue' => (float) ($i['amount'] ?? 0)],
        ]]], array_values((array) $this->items));

        return [
            'number' => $this->number ? ['stringValue' => $this->number] : ['nullValue' => null],
            'eventId' => $this->event_id ? ['stringValue' => $this->event_id] : ['nullValue' => null],
            'date' => ['stringValue' => $this->date->format('Y-m-d')],
            'toName' => ['stringValue' => (string) $this->to_name],
            'items' => ['arrayValue' => $items === [] ? new \stdClass : ['values' => $items]],
            'subtotal' => ['doubleValue' => (float) $this->subtotal],
            'discount' => ['doubleValue' => (float) $this->discount],
            'total' => ['doubleValue' => (float) $this->total],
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
        $items = array_values(array_map(fn ($i) => [
            'description' => (string) ($i['description'] ?? ''),
            'amount' => (float) ($i['amount'] ?? 0),
        ], array_filter((array) ($data['items'] ?? []), 'is_array')));

        return [
            'number' => ($data['number'] ?? null) ?: null,
            'event_id' => ($data['eventId'] ?? null) ?: null,
            'date' => (string) ($data['date'] ?? now()->toDateString()),
            'to_name' => (string) ($data['toName'] ?? ''),
            'items' => $items,
            'subtotal' => (float) ($data['subtotal'] ?? 0),
            'discount' => (float) ($data['discount'] ?? 0),
            'total' => (float) ($data['total'] ?? 0),
            'created_by' => ($data['createdBy'] ?? null) ?: null,
            'created_by_name' => ($data['createdByName'] ?? null) ?: null,
            'cancelled' => (bool) ($data['cancelled'] ?? false),
            'cancel_reason' => ($data['cancelReason'] ?? null) ?: null,
            'cancelled_by_name' => ($data['cancelledByName'] ?? null) ?: null,
            'cancelled_at' => ($data['cancelledAt'] ?? null) ?: null,
        ];
    }
}
