<?php

namespace App\Support;

use App\Models\User;

class Modules
{
    /**
     * Get the sidebar menu groups.
     */
    public static function menu(): array
    {
        return config('modules.groups', []);
    }

    /**
     * Modules rendered as plain pages (full reload, without Livewire).
     */
    public static function plainPages(): array
    {
        return [
            'permohonan-masuk',
            'permohonan-saya',
            'permohonan-resign',
            'permohonan-tidak-memperpanjang-kontrak',
            \App\Models\PermohonanRequest::TYPE_CUTI,
            \App\Models\PermohonanRequest::TYPE_KELUAR,
            \App\Models\PermohonanRequest::TYPE_DINAS_DALAM,
            \App\Models\PermohonanRequest::TYPE_DINAS_LUAR,
            \App\Models\PermohonanRequest::TYPE_ABSENSI,
        ];
    }

    /**
     * Get the sidebar menu groups the user is allowed to see.
     */
    public static function menuFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        foreach (static::menu() as $group) {
            // Grup khusus permission tidak ditampilkan di sidebar utama.
            if (! empty($group['permissions_only'])) {
                continue;
            }

            $items = [];

            foreach ($group['items'] ?? [] as $item) {
                // Item yang hanya berupa izin (mis. akses semua permohonan masuk)
                // tidak ditampilkan di sidebar.
                if (($item['sidebar'] ?? true) === false) {
                    continue;
                }

                // Item navigasi yang bukan halaman (mis. pintu masuk Pengaturan).
                if (($item['permission'] ?? true) === false) {
                    if (! empty($item['settings']) && static::hasSettingsAccess($user)) {
                        $items[] = $item;
                    }

                    continue;
                }

                if (! empty($item['children'])) {
                    $children = array_values(array_filter(
                        $item['children'],
                        fn (array $child) => $user->canAccess($child['slug'] ?? null),
                    ));

                    if ($children === []) {
                        continue;
                    }

                    $item['children'] = $children;
                    $items[] = $item;

                    continue;
                }

                if ($user->canAccess($item['slug'] ?? null)) {
                    $items[] = $item;
                }
            }

            if ($items === []) {
                continue;
            }

            $group['items'] = $items;
            $groups[] = $group;
        }

        return $groups;
    }

    /**
     * Settings pages that can be granted to a user.
     *
     * @return list<array{label: string, icon?: string, slug: string}>
     */
    public static function settings(): array
    {
        foreach (static::menu() as $group) {
            if (! empty($group['permissions_only'])) {
                return $group['items'] ?? [];
            }
        }

        return [];
    }

    /**
     * Whether the user can open at least one settings page.
     */
    protected static function hasSettingsAccess(User $user): bool
    {
        foreach (static::settings() as $page) {
            if ($user->canAccess($page['slug'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Flatten every module that has a slug into a keyed array.
     */
    public static function all(): array
    {
        $modules = [];

        foreach (static::menu() as $group) {
            foreach ($group['items'] ?? [] as $item) {
                static::collect($item, $modules);
            }
        }

        return $modules;
    }

    /**
     * Find a module by its slug.
     */
    public static function find(string $slug): ?array
    {
        return static::all()[$slug] ?? null;
    }

    /**
     * Recursively collect module items that have a slug.
     */
    protected static function collect(array $item, array &$modules): void
    {
        if (($item['permission'] ?? true) === false) {
            return;
        }

        if (! empty($item['slug'])) {
            $modules[$item['slug']] = $item;
        }

        foreach ($item['children'] ?? [] as $child) {
            static::collect($child, $modules);
        }
    }
}
