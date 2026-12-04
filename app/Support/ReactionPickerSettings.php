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
    public static function editableRows(): array {
        $rows = self::rows();
        $catalog = CustomReactions::catalog();
        $known = [];
        foreach ($rows as &$row) {
            $key = mb_strtolower(trim($row['name']), 'UTF-8');
            $known[$key] = true;
            $tokens = preg_split('/\s+/u', trim($row['emojis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $ordered = [];
            foreach ($tokens as $token) {
                if (! str_starts_with($token, 'r:') || (isset($catalog[$token]) && mb_strtolower(trim($catalog[$token]['pack']), 'UTF-8') === $key)) $ordered[] = $token;
            }
            foreach ($catalog as $token => $item) {
                if (mb_strtolower(trim($item['pack']), 'UTF-8') === $key && ! in_array($token, $ordered, true)) $ordered[] = $token;
            }
            $row['emojis'] = implode(' ', $ordered);
            $row['items'] = array_map(fn ($token) => ['token' => $token], $ordered);
        }
        unset($row);
        foreach ($catalog as $token => $item) {
            $key = mb_strtolower(trim($item['pack']), 'UTF-8');
            if (isset($known[$key])) continue;
            $known[$key] = true;
            $tokens = array_keys(array_filter($catalog, fn ($i) => mb_strtolower(trim($i['pack']), 'UTF-8') === $key));
            $rows[] = ['name'=>$item['pack'],'icon'=>'','enabled'=>true,'emojis'=>implode(' ', $tokens),'items'=>array_map(fn ($t)=>['token'=>$t], $tokens)];
        }
        return $rows;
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
        return array_values(array_filter(array_unique(array_merge([], ...array_column(self::groups(),'items'))), fn ($token) => ! str_starts_with($token, 'r:')));
    }
    public static function save(array $rows): void {
        DB::table('reaction_picker_settings')->updateOrInsert(['id'=>1],['groups'=>json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
}
