<?php

namespace App\Models\Concerns;

/**
 * A local table that is mirrored to a Firestore collection by App\Services\SyncService.
 * Rows edited on this phone are "pending" until pushed.
 */
interface Syncs
{
    /** Firestore collection name. */
    public static function collection(): string;

    /** Firestore document fields (typed values). */
    public function toFirestoreFields(): array;

    /** Local attributes from a decoded Firestore document. */
    public static function attributesFromFirestore(array $data): array;
}
