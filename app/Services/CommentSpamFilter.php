<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\SiteSetting;

class CommentSpamFilter
{
    public function shouldFlag(int $userId, string $body): bool
    {
        $settings = SiteSetting::current();

        if (! $settings || ! $settings->comment_spam_enabled) {
            return false;
        }

        // Word matches are masked at display time, not sent for moderation.
        $maxLinks = max(0, (int) ($settings->comment_spam_max_links ?? 2));
        preg_match_all('~(?:https?://|www\.)[^\s<]+~iu', $body, $matches);
        if (count($matches[0] ?? []) > $maxLinks) {
            return true;
        }

        $rateLimit = max(1, (int) ($settings->comment_spam_rate_limit ?? 4));
        if (Comment::query()->where('user_id', $userId)->where('created_at', '>=', now()->subMinute())->count() >= $rateLimit) {
            return true;
        }

        if (filled(trim($body))) {
            return Comment::query()
                ->where('user_id', $userId)
                ->where('body', trim($body))
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();
        }

        return false;
    }

}
