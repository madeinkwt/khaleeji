<?php

namespace App\Services;

use App\Models\NotificationRead;
use App\Models\PromoNotification;
use App\Models\User;
use Illuminate\Support\Collection;

/** Promo notifications and who has opened them. Guests are tracked in the session. */
class Inbox
{
    public static function visible(): Collection
    {
        return PromoNotification::visible()->get();
    }

    /** @return array<int, int> */
    public static function readIds(?User $user, bool $sessionForGuests = false): array
    {
        if ($user) {
            return NotificationRead::query()
                ->where('user_id', $user->id)
                ->pluck('promo_notification_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if (! $sessionForGuests) {
            return [];
        }

        return array_map('intval', session('read_notifications', []));
    }

    public static function unread(?User $user, bool $sessionForGuests = false): int
    {
        if (! $user && ! $sessionForGuests) {
            return 0;
        }

        $read = static::readIds($user, $sessionForGuests);

        return static::visible()->whereNotIn('id', $read)->count();
    }

    public static function markAll(?User $user, bool $sessionForGuests = false): void
    {
        static::mark($user, static::visible()->pluck('id'), $sessionForGuests);
    }

    public static function mark(?User $user, iterable $ids, bool $sessionForGuests = false): void
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return;
        }

        if ($user) {
            foreach ($ids as $id) {
                NotificationRead::query()->firstOrCreate([
                    'user_id' => $user->id,
                    'promo_notification_id' => $id,
                ]);
            }

            return;
        }

        if (! $sessionForGuests) {
            return;
        }

        $merged = collect(session('read_notifications', []))->map(fn ($id) => (int) $id)->merge($ids)->unique()->values()->all();
        session(['read_notifications' => $merged]);
    }
}
