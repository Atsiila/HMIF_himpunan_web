<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * @param  Collection<int, User>|array<int, User>|User|null  $recipients
     */
    public function push(Collection|array|User|null $recipients, string $title, string $body = '', ?string $url = null, string $icon = 'bi-bell', string $type = 'info'): int
    {
        if ($recipients === null) {
            return 0;
        }

        if ($recipients instanceof User) {
            $recipients = collect([$recipients]);
        }

        $rows = collect($recipients)
            ->filter()
            ->unique('id')
            ->map(fn (User $user) => [
                'user_id' => $user->getKey(),
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'icon' => $icon,
                'type' => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->all();

        foreach (array_chunk($rows, 200) as $chunk) {
            Notification::insert($chunk);
        }

        return count($rows);
    }

    /**
     * Semua pengguna dengan salah satu permission yang diberikan.
     */
    public function usersWithPermission(string ...$slugs): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('roles.permissions', function ($query) use ($slugs) {
                $query->whereIn('slug', $slugs);
            })
            ->get();
    }
}
