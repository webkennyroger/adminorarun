<?php

namespace App\Helpers;

use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Monta o menu lateral a partir de config/admin_sidebar.php: filtra por permissão (Gates), calcula o item ativo
 * e as contagens de badge. Substitui o antigo MenuHelper.
 */
class SidebarMenu
{
    /**
     * Grupos visíveis para o usuário, cada item com url, active e badge (inteiro).
     *
     * @return array<int, array{group: string, icon: string, defaultOpen: bool, active: bool, badge: int, items: array<int, array<string, mixed>>}>
     */
    public static function groups(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        foreach (config('admin_sidebar', []) as $section) {
            $items = [];

            foreach ($section['items'] ?? [] as $item) {
                if (! Route::has($item['route']) || ! self::allows($user, $item)) {
                    continue;
                }

                $items[] = array_merge($item, [
                    'url' => route($item['route']),
                    'active' => self::isActive($item),
                    'badge' => self::badge($item['badge'] ?? null, $user),
                ]);
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'group' => $section['group'],
                'icon' => $section['icon'] ?? 'squares-2x2',
                'defaultOpen' => (bool) ($section['defaultOpen'] ?? false),
                'active' => collect($items)->contains('active', true),
                'badge' => (int) collect($items)->sum('badge'),
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * Lista plana (rótulo, grupo, url) para a busca "Ir para" do cabeçalho.
     *
     * @return array<int, array{label: string, group: string, url: string, icon: string}>
     */
    public static function searchIndex(?User $user): array
    {
        return collect(self::groups($user))
            ->flatMap(fn (array $group) => collect($group['items'])->map(fn (array $item) => [
                'label' => $item['label'],
                'group' => $group['group'],
                'url' => $item['url'],
                'icon' => $item['icon'],
            ]))
            ->values()
            ->all();
    }

    public static function isActive(array $item): bool
    {
        return request()->routeIs($item['route'], ...($item['also'] ?? []));
    }

    /** Aplica "can" (todos os Gates passam) e "cannot" (o Gate não pode passar). */
    protected static function allows(User $user, array $item): bool
    {
        foreach ((array) ($item['can'] ?? []) as $ability) {
            if (Gate::forUser($user)->denies($ability)) {
                return false;
            }
        }

        foreach ((array) ($item['cannot'] ?? []) as $ability) {
            if (Gate::forUser($user)->allows($ability)) {
                return false;
            }
        }

        return true;
    }

    protected static function badge(?string $key, User $user): int
    {
        return match ($key) {
            'chat' => Message::where('receiver_id', $user->id)->whereNull('read_at')->count(),
            'reports' => Report::where('status', 'pending')->count(),
            default => 0,
        };
    }
}
