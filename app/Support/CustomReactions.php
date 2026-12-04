<?php
namespace App\Support;
use App\Models\CustomReaction;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
final class CustomReactions {
    public static function catalog(): array {
        return once(function () {
            if (! Schema::hasTable('custom_reactions')) return [];
            return CustomReaction::query()->orderBy('sort_order')->orderBy('id')->get()->mapWithKeys(fn ($r) => [
                'r:'.$r->id => ['id'=>$r->id,'legacy'=>$r->legacy_emoji,'dislike'=>(bool)$r->is_dislike,'order'=>$r->sort_order,'name'=>$r->name,'pack'=>$r->pack,'url'=>$r->image_path ? Storage::disk('public')->url($r->image_path) : null,'symbol'=>$r->symbol,'pro'=>$r->is_pro,'active'=>$r->is_active],
            ])->all();
        });
    }
    public static function groups(): array {
        $groups = [];
        $keyFor = static fn (string $name): string => mb_strtolower(trim($name), 'UTF-8');
        $catalog = self::catalog();
        $disabled = [];
        foreach (ReactionPickerSettings::rows() as $row) {
            if (! ($row['enabled'] ?? true)) $disabled[$keyFor($row['name'])] = true;
        }
        foreach (ReactionPickerSettings::groups() as $group) {
            $key = $keyFor($group['name']);
            $group['items'] = array_values(array_filter($group['items'], fn ($token) => !str_starts_with($token,'r:') || (isset($catalog[$token]) && $catalog[$token]['active'] && (($catalog[$token]['legacy'] ?? null) !== null || $keyFor($catalog[$token]['pack']) === $key))));
            if (! $group['items']) continue;
            $key = $keyFor($group['name']);
            if (! isset($groups[$key])) {
                $groups[$key] = $group;
            } else {
                $groups[$key]['items'] = array_values(array_unique(array_merge($groups[$key]['items'], $group['items'])));
            }
        }
        foreach ($catalog as $token => $item) {
            if (! $item['active']) continue;
            $key = $keyFor($item['pack']);
            if (isset($disabled[$key])) continue;
            $groups[$key] ??= ['name' => $item['pack'], 'items' => []];
            if (! in_array($token, $groups[$key]['items'], true)) $groups[$key]['items'][] = $token;
        }
        foreach ($groups as &$group) {
            $group['items'] = collect($group['items'])->sortBy(fn ($token) => $catalog[$token]['order'] ?? 0)->values()->all();
            // Category badge only when every reaction in it is premium.
            $group['pro'] = count($group['items']) > 0
                && collect($group['items'])->every(fn ($token) => (bool) ($catalog[$token]['pro'] ?? false));
        }
        unset($group);
        return array_values($groups);
    }
    public static function tokenFor(string $emoji): string {
        foreach (self::catalog() as $token => $item) {
            if (($item['legacy'] ?? null) === $emoji) return $token;
        }
        return $emoji;
    }
    public static function allowed(string $token, $user, ?string $mine = null): bool {
        $item = self::catalog()[$token] ?? null;
        return $item && ($token === $mine || ($item['active'] && (! $item['pro'] || $user?->isPro()) && collect(self::groups())->contains(fn ($group) => in_array($token, $group['items'], true))));
    }
}
