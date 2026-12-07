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

    /**
     * Editor blocks store image captions, alternative text, headings, lists and
     * other written content in body JSON. Include the existing public metadata
     * and tag records as well, without searching private account information.
     */
    public static function matchPosts(Builder $query, string $term): Builder
    {
        $pattern = self::pattern($term);
        $encoded = json_encode($term, JSON_THROW_ON_ERROR);
        $escapedPattern = self::pattern(substr($encoded, 1, -1));

        return $query->where(function (Builder $q) use ($pattern, $escapedPattern): void {
            foreach (['title', 'excerpt', 'body', 'meta_description', 'content_source', 'location', 'tags'] as $field) {
                $q->orWhereRaw("posts.$field LIKE ? ESCAPE '!'", [$pattern]);
            }
            if ($escapedPattern !== $pattern) {
                $q->orWhereRaw("posts.body LIKE ? ESCAPE '!'", [$escapedPattern]);
            }
            $q->orWhereHas('tagRecords', fn (Builder $tags) => $tags
                ->where(fn (Builder $tag) => $tag->whereRaw("tags.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("tags.slug LIKE ? ESCAPE '!'", [$pattern])));
        });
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
