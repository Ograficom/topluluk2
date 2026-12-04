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
                'r:'.$r->id => ['name'=>$r->name,'pack'=>$r->pack,'url'=>$r->image_path ? Storage::disk('public')->url($r->image_path) : null,'symbol'=>$r->symbol,'pro'=>$r->is_pro,'active'=>$r->is_active],
            ])->all();
        });
    }
    public static function groups(): array {
        $groups = collect(config('redesign.reactions.groups', []))->map(fn ($items,$name) => ['name'=>$name,'items'=>$items])->values()->all();
        $packs = [];
        foreach (self::catalog() as $token=>$item) {
            if (! $item['active']) continue;
            $key = $item['pack'].'|'.(int) $item['pro'];
            $packs[$key] ??= ['name'=>$item['pack'],'pro'=>$item['pro'],'items'=>[]];
            $packs[$key]['items'][] = $token;
        }
        return array_merge($groups,array_values($packs));
    }
    public static function allowed(string $token, $user, ?string $mine = null): bool {
        $item = self::catalog()[$token] ?? null;
        return $item && ($token === $mine || ($item['active'] && (! $item['pro'] || $user?->isPro())));
    }
}
