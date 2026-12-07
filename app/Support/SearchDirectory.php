<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class SearchDirectory
{
    public static function pattern(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }

    public static function members(string $term, ?User $viewer): Builder
    {
        $pattern = self::pattern($term);
        return User::query()
            ->select(['id', 'username', 'full_name', 'name', 'avatar_path', 'is_verified', 'verification_status', 'is_company', 'is_company_verified'])
            ->where(function (Builder $query) use ($pattern): void {
                foreach (['username', 'full_name', 'name'] as $field) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where($field, 'not like', '%@%')
                        ->whereRaw("$field LIKE ? ESCAPE '!'", [$pattern]));
                }
            })
            ->when($viewer, fn (Builder $q) => $q
                ->whereNotIn('id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('id', $viewer->blockedByUsers()->select('users.id')))
            ->orderBy('id');
    }

    public static function channels(string $term): Builder
    {
        $pattern = self::pattern($term);
        return Channel::query()->active()
            ->select(['id', 'name', 'slug', 'image_path'])
            ->where(fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]))
            ->orderBy('name')->orderBy('id');
    }
}
