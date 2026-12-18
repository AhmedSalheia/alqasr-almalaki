<?php

namespace App\Models;

use App\Models\Concerns\Syncs;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One weekly expense line (admins only). Never deleted, only cancelled.
 *
 * @property string $id
 * @property string|null $number
 * @property Carbon $date
 * @property string $category
 * @property float $amount
 * @property string|null $note
 * @property bool $cancelled
 */
class Expense extends Model implements Syncs
{
    use HasUuids;

    public const SYNCED = 'synced';

    public const PENDING = 'pending';

    public const CATEGORIES = ['salaries', 'services', 'workers', 'maintenance', 'cleaning', 'hospitality', 'supplies', 'other'];

    protected $fillable = [
        'id', 'number', 'date', 'category', 'amount', 'note', 'created_by', 'created_by_name',
        'cancelled', 'cancel_reason', 'cancelled_by_name', 'cancelled_at', 'sync_status', 'remote_updated_at',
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

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('cancelled', false);
    }

    public static function collection(): string
    {
        return 'expenses';
    }

    public function toFirestoreFields(): array
    {
        return [
            'number' => $this->number ? ['stringValue' => $this->number] : ['nullValue' => null],
            'date' => ['stringValue' => $this->date->format('Y-m-d')],
            'category' => ['stringValue' => (string) $this->category],
            'amount' => ['doubleValue' => (float) $this->amount],
            'note' => ['stringValue' => (string) $this->note],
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
            'date' => (string) ($data['date'] ?? now()->toDateString()),
            'category' => in_array($data['category'] ?? '', self::CATEGORIES, true) ? $data['category'] : 'other',
            'amount' => (float) ($data['amount'] ?? 0),
            'note' => ($data['note'] ?? null) ?: null,
            'created_by' => ($data['createdBy'] ?? null) ?: null,
            'created_by_name' => ($data['createdByName'] ?? null) ?: null,
            'cancelled' => (bool) ($data['cancelled'] ?? false),
            'cancel_reason' => ($data['cancelReason'] ?? null) ?: null,
            'cancelled_by_name' => ($data['cancelledByName'] ?? null) ?: null,
            'cancelled_at' => ($data['cancelledAt'] ?? null) ?: null,
        ];
    }
}
