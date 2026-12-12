<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostPoll;
use App\Models\PostPollOption;
use App\Models\PostPollVote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Yazıya eklenen anket: 2–4 seçenek, isteğe bağlı soru ve süre. Kişi başına tek oy;
 * sonuçlar oy verince, anket bitince ya da yazının sahibine görünür.
 */
class PostPollService
{
    public const MIN_OPTIONS = 2;
    public const MAX_OPTIONS = 4;
    public const DURATIONS = [0, 1, 3, 7, 30];

    public function rules(): array
    {
        return [
            'poll_enabled' => ['sometimes', 'boolean'],
            'poll_question' => ['nullable', 'string', 'max:200'],
            'poll_options' => ['nullable', 'array', 'max:'.self::MAX_OPTIONS],
            'poll_options.*' => ['nullable', 'string', 'max:80'],
            'poll_duration' => ['nullable', 'integer', 'in:'.implode(',', self::DURATIONS)],
        ];
    }

    /** @return array{question: ?string, options: list<string>, duration: int}|null */
    public function fromRequest(Request $request): ?array
    {
        if (! $request->boolean('poll_enabled')) return null;

        $options = [];
        foreach ((array) $request->input('poll_options', []) as $option) {
            $text = trim(preg_replace('/\s+/u', ' ', (string) $option) ?? '');
            if ($text === '') continue;
            $key = mb_strtolower($text);
            if (! isset($options[$key])) $options[$key] = mb_substr($text, 0, 80);
        }
        $options = array_values($options);
        if (count($options) < self::MIN_OPTIONS) {
            throw ValidationException::withMessages(['poll_options' => 'Anket için en az iki farklı seçenek yazın.']);
        }

        $question = trim((string) $request->input('poll_question', ''));

        return [
            'question' => $question !== '' ? mb_substr($question, 0, 200) : null,
            'options' => array_slice($options, 0, self::MAX_OPTIONS),
            'duration' => (int) $request->input('poll_duration', 0),
        ];
    }

    public function create(Post $post, array $data): PostPoll
    {
        // Zamanlanmış yazıda süre, yazının yayına girdiği andan başlar.
        $start = $post->published_at && $post->published_at->isFuture() ? $post->published_at->copy() : now();
        $poll = PostPoll::create([
            'post_id' => $post->id,
            'question' => $data['question'],
            'closes_at' => $data['duration'] > 0 ? $start->addDays($data['duration']) : null,
        ]);
        foreach ($data['options'] as $position => $text) {
            $poll->options()->create(['text' => $text, 'position' => $position]);
        }
        $post->forceFill(['has_poll' => true])->saveQuietly();

        return $poll;
    }

    /**
     * Düzenlemede: oy almamış anket değiştirilebilir ya da kaldırılabilir; oy almış anketin
     * seçenekleri sonuçları bozmamak için değişmez (yalnız kaldırılabilir).
     */
    public function syncOnUpdate(Post $post, Request $request, ?array $data): void
    {
        if (! $request->has('poll_enabled')) return;
        $poll = $post->poll()->first();

        DB::transaction(function () use ($post, $poll, $data, $request): void {
            if (! $data) {
                if ($poll && $request->boolean('poll_remove')) {
                    $poll->delete();
                    $post->forceFill(['has_poll' => false])->saveQuietly();
                }
                return;
            }
            if ($poll && $poll->votes_count > 0) return;
            if ($poll && $this->unchanged($poll, $data)) return;
            if ($poll) $poll->delete();
            $this->create($post, $data);
        });
    }

    private function unchanged(PostPoll $poll, array $data): bool
    {
        $duration = $poll->closes_at ? max(1, (int) round($poll->created_at->diffInDays($poll->closes_at))) : 0;

        return $poll->question === $data['question']
            && $poll->options()->pluck('text')->all() === $data['options']
            && $duration === $data['duration'];
    }

    /** @return PostPollOption Oy verilen seçenek. */
    public function vote(PostPoll $poll, User $user, int $optionId): PostPollOption
    {
        if ($poll->isClosed()) {
            throw ValidationException::withMessages(['option' => 'Bu anket sona erdi.']);
        }
        $option = $poll->options()->whereKey($optionId)->first();
        if (! $option) {
            throw ValidationException::withMessages(['option' => 'Geçerli bir seçenek seçin.']);
        }

        try {
            DB::transaction(function () use ($poll, $user, $option): void {
                PostPollVote::create(['post_poll_id' => $poll->id, 'post_poll_option_id' => $option->id, 'user_id' => $user->id]);
                PostPollOption::query()->whereKey($option->id)->increment('votes_count');
                PostPoll::query()->whereKey($poll->id)->increment('votes_count');
            });
        } catch (QueryException $exception) {
            // Aynı kişinin ikinci oyu (benzersiz anahtar): ilk oyu geçerli kalır.
            if (! PostPollVote::query()->where('post_poll_id', $poll->id)->where('user_id', $user->id)->exists()) throw $exception;
        }

        return $option;
    }
}
