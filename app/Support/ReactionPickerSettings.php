<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
final class ReactionPickerSettings {
    public static function defaults(): array {
        return collect(config('redesign.reactions.groups', []))->map(fn ($items,$name) => ['name'=>$name,'icon'=>$items[0] ?? '', 'enabled'=>true,'emojis'=>implode(' ', $items)])->values()->all();
    }
    public static function rows(): array {
        return once(function () {
            if (! Schema::hasTable('reaction_picker_settings')) return self::defaults();
            $json = DB::table('reaction_picker_settings')->where('id',1)->value('groups');
            return $json === null ? self::defaults() : (json_decode($json,true) ?? self::defaults());
        });
    }
    public static function groups(): array {
        $groups = [];
        foreach (self::rows() as $row) {
            if (! ($row['enabled'] ?? true)) continue;
            $items = array_values(array_unique(preg_split('/\s+/u', trim($row['emojis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []));
            if (! $items) continue;
            $groups[] = ['name'=>$row['name'],'items'=>$items,'icon'=>filled($row['icon'] ?? null) ? $row['icon'] : $items[0]];
        }
        return $groups;
    }
    public static function allowed(): array {
        return array_values(array_unique(array_merge([], ...array_column(self::groups(),'items'))));
    }
    public static function save(array $rows): void {
        DB::table('reaction_picker_settings')->updateOrInsert(['id'=>1],['groups'=>json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
