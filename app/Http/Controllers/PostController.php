<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverUserNotification;
use App\Jobs\QueueNotificationRecipients;
use App\Models\Advertisement;
use App\Models\Channel;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\RssItem;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:latest,popular,views'],
            'period' => ['nullable', 'in:day,week,month,year'],
            // Gelişmiş arama (2026-12-13): yazar ve etiket süzgeci.
            'yazar' => ['nullable', 'string', 'max:30'],
            'etiket' => ['nullable', 'string', 'max:60'],
        ]);
        $search = trim($validated['q'] ?? '');
        $searchAuthor = $search !== '' ? ltrim(trim($validated['yazar'] ?? ''), '@') : '';
        $searchTag = $search !== '' ? Str::slug(ltrim(trim($validated['etiket'] ?? ''), '#')) : '';
        if ($search === '' && $request->routeIs('posts.index')) app(\App\Services\GoogleAnalyticsMeasurement::class)->recordApprovedSubscriptions($request);
        $viewer = $request->user();
        // Ayarlar > Akış: ana sayfa kullanıcının seçtiği akışla açılır (sıralama verilmemişse).
        if ($viewer?->feed_default === 'following' && ! isset($validated['sort']) && $search === '' && ! $request->has('page')
            && $request->routeIs('posts.index', 'legacy.home')) {
            return redirect()->route('community.following');
        }
        $sort = $validated['sort'] ?? ($viewer?->feed_default === 'popular' ? 'popular' : 'latest');
        $period = $validated['period'] ?? null;

        // 18+ yazılar akışta kalır; görseli ve videosu 18+ içeriği açmayanlara bulanık gösterilir (posts._media).
        $posts = Post::query()->published()->whereNull('advertisement_id')
            ->with(['user', 'channel', 'coauthors', 'tagRecords', 'comments' => fn ($query) => $query->with('user')->latest()->limit(1)])
            ->withCount('comments')
            ->withCount([
                'reactions as likes_count' => fn (Builder $query) => $query->where('type', PostReaction::LIKE),
                'reactions as dislikes_count' => fn (Builder $query) => $query->where('type', PostReaction::DISLIKE),
            ])
            ->when($viewer, fn (Builder $query) => $query->with(['reactions' => fn (Relation $r) => $r->where('user_id', $viewer->id)]))
            ->when($viewer, fn (Builder $query) => $query->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            // Ayarlar > Akış: gizlenen kanallar ve kelimeler (aramada uygulanmaz).
            ->when($search === '', fn (Builder $query) => \App\Support\FeedFilters::apply($query, $viewer))
            ->when($search !== '', fn (Builder $query) => \App\Support\SearchDirectory::matchPosts($query, $search))
            ->when($searchAuthor !== '', fn (Builder $query) => $query->whereHas('user', fn (Builder $user) => $user->where('username', $searchAuthor)))
            ->when($searchTag !== '', fn (Builder $query) => $query->whereHas('tagRecords', fn (Builder $tag) => $tag->where('tags.slug', $searchTag)))
            ->when($period, fn (Builder $query) => $query->where('published_at', '>=', match ($period) {
                'day' => now()->subDay(), 'week' => now()->subWeek(), 'month' => now()->subMonth(), 'year' => now()->subYear(),
            }))
            ->when($sort === 'popular', fn (Builder $query) => $query->orderByDesc('likes_count'))
            ->when($sort === 'views', fn (Builder $query) => $query->orderByDesc('views'))
            // Latest includes every eligible author's posts in chronological order.
            ->when($sort === 'latest', fn (Builder $query) => $query->orderByDesc('published_at')->orderByDesc('id'))
            ->paginate(10)->withQueryString();

        $ads = collect(); // Selected centrally after the page content is checked.

        $this->setViewerReactions($posts);
        $view = $request->routeIs('home.preview') ? 'posts.dtf-home' : 'posts.index';
        if ($request->routeIs('home.preview')) {
            $previewComments = \App\Models\Comment::query()
                ->where('is_spam', false)->whereNull('parent_id')
                ->with(['user', 'post'])
                ->whereHas('post', fn (Builder $q) => $q->published()
                    ->when(! $viewer?->show_adult_content, fn (Builder $q) => $q->where('is_adult', false))
                    ->when($viewer, fn (Builder $q) => $q->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                        ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id'))))
                ->when($viewer, fn (Builder $q) => $q->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                    ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
                ->latest()->limit(8)->get();
            return view($view, compact('posts', 'ads', 'search', 'sort', 'period', 'previewComments'));
        }
        $searchMembers = $search !== ''
            ? \App\Support\SearchDirectory::members($search, $viewer)->simplePaginate(12, ['*'], 'members_page')->withQueryString()
            : null;
        $searchChannels = $search !== ''
            ? \App\Support\SearchDirectory::channels($search)->simplePaginate(12, ['*'], 'channels_page')->withQueryString()
            : null;

        $searchSuggestion = $search !== '' && $posts->total() === 0 && $posts->onFirstPage()
            ? \App\Support\SearchSuggestion::for($search) : null;

        return view($view, compact('posts', 'ads', 'search', 'sort', 'period', 'searchMembers', 'searchChannels', 'searchAuthor', 'searchTag', 'searchSuggestion'));
    }

    public function latestIndicator(Request $request): \Illuminate\Http\JsonResponse
    {
        $viewer = $request->user();
        $post = Post::query()->published()->whereNull('advertisement_id')
            ->when($viewer, fn (Builder $query) => $query->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            ->tap(fn (Builder $query) => \App\Support\FeedFilters::apply($query, $viewer))
            ->orderByDesc('published_at')->orderByDesc('id')->first(['id', 'published_at']);

        return response()->json([
            'time' => $post?->published_at?->getTimestamp() ?? 0,
            'id' => $post?->id ?? 0,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function tagSuggestions(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $prefix = Str::slug(trim($validated['q'] ?? '', " \t\n\r#"));
        if ($prefix === '') return response()->json([])->header('Cache-Control', 'no-store');

        // Slugs normalize Turkish letters and case; the prefix contains no SQL wildcards.
        $tags = Tag::query()
            ->where('slug', 'like', $prefix.'%')
            ->withCount('posts')
            ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [$prefix])
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'slug']);

        return response()->json($tags->map(fn (Tag $tag) => [
            'name' => $tag->name,
            'slug' => $tag->slug,
        ])->values())->header('Cache-Control', 'no-store');
    }

    public function create(Request $request): View
    {
        // Share Target only prepares a draft; never publishes on GET.
        $readShared = static function (string $key, int $limit) use ($request): string {
            $value = $request->query($key);
            return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
        };
        $sharedTitle = $readShared('share_title', 255);
        $sharedText = $readShared('share_text', 10000);
        $sharedUrl = $readShared('share_url', 2048);
        if ($sharedUrl !== '' && ! in_array(parse_url($sharedUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $sharedUrl = '';
        }
        $sharedContent = trim(implode("\n\n", array_filter([$sharedText, $sharedUrl], static fn ($value) => $value !== '')));
        $sharedBody = $sharedContent === '' ? '' : json_encode([
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => nl2br(e($sharedContent), false)]]],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        return view('posts.create', [
            'channels' => Channel::query()->active()->orderBy('name')->get(),
            'user' => $request->user(),
            'sharedTitle' => $sharedTitle,
            'sharedBody' => $sharedBody,
            'sharedExcerpt' => mb_substr($sharedContent, 0, 500),
        ]);
    }

    /** Taslaklarım: yazarın taslakları ve zamanlanmış yazıları. */
    public function drafts(Request $request): View
    {
        $user = $request->user();
        $posts = Post::query()->draftsAndScheduledFor($user)
            ->with(['channel', 'series'])
            ->orderByDesc('is_draft')
            ->orderByRaw('CASE WHEN is_draft THEN NULL ELSE published_at END ASC')
            ->latest('updated_at')
            ->paginate(20)->withQueryString();

        return view('posts.drafts', ['posts' => $posts, 'timezone' => $user->timezone ?: config('app.timezone')]);
    }

    public function edit(Request $request, Post $post): View
    {
        abort_unless($post->canEdit($request->user()), 403);
        return view('posts.create', [
            'channels' => Channel::query()->active()->orderBy('name')->get(),
            'user' => $request->user(),
            'post' => $post,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->publishPost($request);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'message' => $request->session()->get('status', 'Gönderi kaydedildi.'),
                'redirect' => $result->getTargetUrl(),
            ], 201)->header('Cache-Control', 'no-store');
        }

        return $result;
    }

    public function publishPost(Request $request, ?Post $quoteSource = null): RedirectResponse
    {
        $validated = $request->validate([
            'title' => [$quoteSource ? 'nullable' : 'required', 'string', 'max:255'],
            'channel_id' => ['nullable', Rule::exists('channels', 'id')->where('is_active', true)],
            'excerpt' => [$quoteSource ? 'nullable' : 'required', 'string', 'max:500'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'content_source' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:250'],
            'cover_filename' => ['nullable', 'string', 'max:100'],
            'cover_caption' => ['nullable', 'string', 'max:250'],
            'media' => ['nullable', 'array', 'max:10'],
            'media.*' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'gallery_order_changed' => ['sometimes', 'boolean'],
            'video_url' => ['nullable', 'url', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && parse_url($value, PHP_URL_SCHEME) !== 'https') $fail('Video bağlantısı HTTPS kullanmalıdır.');
            }],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska', 'max:102400'],
            'tags' => ['nullable', 'string', 'max:500'],
            'is_adult' => ['sometimes', 'boolean'],
            'ai_content_disclosure' => ['sometimes', 'boolean'],
            'show_toc' => ['sometimes', 'boolean'],
            'is_panorama' => ['sometimes', 'boolean'],
            'audience' => ['sometimes', 'required', 'in:public,friends'],
            'collaborators' => ['nullable', 'string', 'max:300'],
            ...$this->publicationRules(),
            ...$this->seriesRules(),
            ...$this->communityRules(),
            ...app(\App\Services\PostPollService::class)->rules(),
        ], $this->postUploadMessages());
        $this->ensureTagLimit($validated['tags'] ?? '');
        $publication = $quoteSource ? ['mode' => 'now', 'at' => null] : $this->resolvePublication($request, $validated);
        $communityAttributes = $quoteSource ? [] : $this->communityAttributes($request, $validated, $request->user(), null);
        $collaboration = app(\App\Services\PostCollaboration::class);
        $invitees = $quoteSource ? collect() : $collaboration->resolve($request->user(), $validated['collaborators'] ?? null);

        if (($validated['audience'] ?? 'public') === 'friends' && $invitees->isNotEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['collaborators' => 'Ortak yazarlı gönderiler herkese açık olmalıdır.']);
        }
        if ($publication['mode'] !== 'now' && $invitees->isNotEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['collaborators' => 'Ortak yazar daveti, yazı hemen yayınlanırken gönderilebilir.']);
        }
        $poll = $quoteSource ? null : app(\App\Services\PostPollService::class)->fromRequest($request);

        if ($request->boolean('is_panorama') && ! $request->hasFile('cover_image') && ! $request->hasFile('media')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cover_image' => '280° panorama için bir fotoğraf yükleyin.']);
        }

        if ($quoteSource) {
            $validated['title'] = filled($validated['title'] ?? null)
                ? $validated['title']
                : Str::limit('Yeniden paylaşım: '.$quoteSource->title, 255, '');
            if (! filled($validated['excerpt'] ?? null)) {
                $validated['excerpt'] = Str::limit(trim(strip_tags((string) $validated['body'])), 500, '') ?: $validated['title'];
                $decoded = json_decode((string) $validated['body'], true);
                if (is_array($decoded) && is_array($decoded['blocks'] ?? null)) {
                    $text = collect($decoded['blocks'])->map(fn ($block) => is_array($block) && is_string(data_get($block, 'data.text')) ? strip_tags(data_get($block, 'data.text')) : '')->filter()->implode(' ');
                    $validated['excerpt'] = Str::limit(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')), 500, '') ?: $validated['title'];
                }
            }
        }

        $slugBase = Str::limit(Str::slug($validated['title']) ?: 'post', 240, '');
        $slug = $slugBase;
        for ($suffix = 1; Post::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = Str::limit($slugBase, 240 - strlen((string) $suffix), '').'-'.$suffix;
        }

        [$videoPath, $coverImage, $mediaPaths] = $this->storePostUploads($request);

        $validated['body'] = $this->resolvePostImageBlocks($validated['body'], $mediaPaths, $mediaPaths);
        if ($request->boolean('gallery_order_changed')) {
            $mediaPaths = $this->orderedGalleryPaths($validated['body'], $mediaPaths);
        }
        $validated['body'] = $this->applyCoverSeo($validated['body'], $coverImage, $validated);
        $tags = $this->parseTags($validated['tags'] ?? '');
        [$post, $invitedIds] = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $quoteSource, $validated, $slug, $coverImage, $mediaPaths, $videoPath, $tags, $collaboration, $invitees, $publication, $poll, $communityAttributes) {
            $post = Post::create([
                'user_id' => $request->user()->id,
                'quoted_post_id' => $quoteSource?->id,
                'channel_id' => $validated['channel_id'] ?? null,
                'title' => $validated['title'],
                'slug' => $slug,
                'excerpt' => $validated['excerpt'],
                'meta_description' => $validated['meta_description'] ?? null,
                'content_source' => $validated['content_source'] ?? null,
                'location' => $validated['location'] ?? null,
                'body' => $validated['body'],
                'cover_image' => $coverImage,
                'media' => $mediaPaths,
                'video_url' => $validated['video_url'] ?? null,
                'video_path' => $videoPath,
                'tags' => $tags,
                'audience' => $validated['audience'] ?? 'public',
                'is_published' => $publication['mode'] !== 'draft',
                'is_draft' => $publication['mode'] === 'draft',
                'publication_announcement_pending' => $publication['mode'] === 'schedule',
                'is_spam' => false,
                'published_at' => match ($publication['mode']) {
                    'draft' => null,
                    'schedule' => $publication['at'],
                    default => now(),
                },
                'is_adult' => $request->boolean('is_adult') || (bool) $quoteSource?->is_adult,
                'show_toc' => $request->boolean('show_toc'),
                'is_panorama' => $request->boolean('is_panorama'),
                // Yalnız ReelSoundController koyar; formdan gelen bir değer buraya ulaşmaz.
                ...($request->attributes->has('reel_sound_id') ? ['sound_post_id' => $request->attributes->get('reel_sound_id')] : []),
                ...$communityAttributes,
                ...$this->aiDisclosure($request),
            ]);
            $this->syncTagRecords($post, $tags);
            if (! $quoteSource) $this->syncSeries($post, $request->user(), $validated);
            if ($poll) app(\App\Services\PostPollService::class)->create($post, $poll);
            $invitedIds = $invitees->isEmpty() ? [] : $collaboration->attach($post, $request->user(), $invitees);
            return [$post, $invitedIds];
        });
        try {
            if (! $quoteSource && $publication['mode'] === 'now' && $post->audience === 'public' && ! $post->is_adult && ! $post->is_spam && $post->adultImageUrls() === []) {
                app(\App\Services\GoogleAnalyticsMeasurement::class)->recordPublishedPost($request);
            }
        } catch (\Throwable) {
            logger()->warning('GA4 post event could not be prepared.');
        }
        $collaboration->notify($post, $invitedIds);

        if ($publication['mode'] === 'draft') {
            return redirect()->route('posts.show', $post)->with('status', 'Taslağın kaydedildi. Yalnız sen görebilirsin.');
        }
        if ($publication['mode'] === 'schedule') {
            return redirect()->route('posts.show', $post)->with('status', 'Yazın '.$this->formatPublicationTime($post, $request->user()).' tarihinde yayınlanacak.');
        }

        // The Post model already awards publication reputation on creation.
        if (! app(\App\Services\PostPublicationAnnouncer::class)->announce($post, $request->user(), $quoteSource)) {
            // The post has already been saved; a queue error must not invite a duplicate submission.
            return redirect()->route('posts.show', $post)->with('status', 'Yazınız yayınlandı, ancak bildirimler kuyruğa alınamadı.');
        }

        return redirect()->route('posts.show', $post)->with('status', 'Yazınız yayınlandı.');
    }

    public function update(Request $request, Post $post): RedirectResponse|JsonResponse
    {
        abort_unless($post->canEdit($request->user()), 403);
        $wasSpam = (bool) $post->is_spam;
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'channel_id' => ['nullable', Rule::exists('channels', 'id')->where('is_active', true)],
            'excerpt' => ['required', 'string', 'max:500'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'content_source' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:250'],
            'cover_filename' => ['nullable', 'string', 'max:100'],
            'cover_caption' => ['nullable', 'string', 'max:250'],
            'media' => ['nullable', 'array', 'max:10'],
            'media.*' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'gallery_order_changed' => ['sometimes', 'boolean'],
            'video_url' => ['nullable', 'url', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && parse_url($value, PHP_URL_SCHEME) !== 'https') $fail('Video bağlantısı HTTPS kullanmalıdır.');
            }],
            'remove_media' => ['nullable', 'array', 'max:10'],
            'remove_media.*' => ['string', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska', 'max:102400'],
            'tags' => ['nullable', 'string', 'max:500'],
            'is_adult' => ['sometimes', 'boolean'],
            'ai_content_disclosure' => ['sometimes', 'boolean'],
            'show_toc' => ['sometimes', 'boolean'],
            'is_panorama' => ['sometimes', 'boolean'],
            'audience' => ['sometimes', 'required', 'in:public,friends'],
            'remove_cover' => ['sometimes', 'boolean'],
            ...$this->publicationRules(),
            ...$this->seriesRules(),
            ...$this->communityRules(),
            ...app(\App\Services\PostPollService::class)->rules(),
        ], $this->postUploadMessages());
        $this->ensureTagLimit($validated['tags'] ?? '', $post);
        // Taslak ve zamanlanmış yazının yayın zamanını yalnız yazarı değiştirir; yayındaki yazı geri alınmaz.
        $wasPending = $post->isPendingPublication();
        $publication = $wasPending && (int) $post->user_id === (int) $request->user()->id && $request->has('publish_mode')
            ? $this->resolvePublication($request, $validated)
            : null;
        $pollData = $post->quoted_post_id ? null : app(\App\Services\PostPollService::class)->fromRequest($request);

        // A published URL is permanent: editing titles or SEO fields must not break existing links.
        $slug = $post->slug;
        if (blank($slug)) {
            $slugBase = Str::limit(Str::slug($validated['title']) ?: 'post', 240, '');
            $slug = $slugBase;
            for ($suffix = 1; Post::query()->where('slug', $slug)->where('id', '<>', $post->id)->exists(); $suffix++) {
                $slug = Str::limit($slugBase, 240 - strlen((string) $suffix), '').'-'.$suffix;
            }
        }

        $audience = $validated['audience'] ?? $post->audience ?? 'public';
        if ($audience !== $post->audience && (int) $post->user_id !== (int) $request->user()->id) {
            abort(403);
        }
        if ($audience === 'friends' && $post->collaborators()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['audience' => 'Ortak yazarlı gönderiler herkese açık olmalıdır.']);
        }

        $hasPanoramaCover = $request->hasFile('cover_image') || (! $request->boolean('remove_cover') && $post->coverImageUrl())
            || $request->hasFile('media')
            || collect($post->media ?? [])->diff($validated['remove_media'] ?? [])->isNotEmpty();
        $isPanorama = array_key_exists('is_panorama', $validated)
            ? $request->boolean('is_panorama') : (bool) $post->is_panorama;
        if ($isPanorama && ! $hasPanoramaCover && $request->boolean('is_panorama')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cover_image' => '280° panorama için bir fotoğraf seçin veya panorama ayarını kapatın.']);
        }

        [$newVideo, $newCover, $newMediaPaths] = $this->storePostUploads($request);

        $communityAttributes = $this->communityAttributes($request, $validated, $post->user ?? $request->user(), $post);
        $tags = $this->parseTags($validated['tags'] ?? '');
        $oldCover = $post->cover_image;
        $oldVideo = $post->video_path;
        $existingMedia = collect($post->media ?? []);
        $removeMedia = collect($validated['remove_media'] ?? []);
        $removedMediaPaths = $existingMedia->filter(fn (string $path) => $removeMedia->contains($path));
        $mediaPaths = $existingMedia->reject(fn (string $path) => $removeMedia->contains($path))->values();
        $renamedPaths = [];
        $renamedOriginals = [];
        $newCopies = [];
        $finalCover = $newCover ?: ($request->boolean('remove_cover') ? null : $oldCover);
        try {
            $filenames = $this->requestedGalleryFilenames($validated['body']);
            foreach ($mediaPaths as $path) {
                if (! isset($filenames['path'][$path])) continue;
                $copy = $this->copyPostImageWithSeoName($path, $filenames['path'][$path]);
                if ($copy !== $path) {
                    $renamedPaths[$path] = $copy;
                    $renamedOriginals[] = $path;
                    $newCopies[] = $copy;
                }
            }
            if (! $newCover && $finalCover && filled($validated['cover_filename'] ?? null)) {
                $copy = $this->copyPostImageWithSeoName($finalCover, $validated['cover_filename']);
                if ($copy !== $finalCover) {
                    $renamedOriginals[] = $finalCover;
                    $newCopies[] = $copy;
                    $finalCover = $copy;
                }
            }
        } catch (\Throwable $exception) {
            $this->cleanupFailedImageCopies([...$newCopies, ...$newMediaPaths, $newCover, $newVideo]);
            throw $exception;
        }
        $mediaPaths = $mediaPaths->map(fn (string $path) => $renamedPaths[$path] ?? $path);
        foreach ($newMediaPaths as $path) {
            $mediaPaths->push($path);
        }
        $validated['body'] = $this->resolvePostImageBlocks($validated['body'], $mediaPaths->all(), $newMediaPaths, $renamedPaths);
        if ($request->boolean('gallery_order_changed')) {
            $mediaPaths = collect($this->orderedGalleryPaths($validated['body'], $mediaPaths->all()));
        }
        $validated['body'] = $this->applyCoverSeo($validated['body'], $finalCover, $validated, $newCover ? null : $post);

        $post->fill([
            'audience' => $audience,
            'media' => $mediaPaths->all(),
            'video_url' => $validated['video_url'] ?? null,
            'channel_id' => $validated['channel_id'] ?? null,
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'],
            'meta_description' => array_key_exists('meta_description', $validated) ? $validated['meta_description'] : $post->meta_description,
            'content_source' => array_key_exists('content_source', $validated) ? $validated['content_source'] : $post->content_source,
            'location' => $validated['location'] ?? null,
            'body' => $validated['body'],
            'tags' => $tags,
            'is_adult' => $request->boolean('is_adult'),
            'show_toc' => array_key_exists('show_toc', $validated) ? $request->boolean('show_toc') : (bool) $post->show_toc,
            'is_panorama' => $isPanorama && $hasPanoramaCover,
            'is_spam' => $wasSpam,
            ...$communityAttributes,
            ...$this->aiDisclosure($request),
        ]);
        $announceNow = false;
        if ($publication && ! $wasSpam) {
            $post->is_draft = $publication['mode'] === 'draft';
            $post->is_published = $publication['mode'] !== 'draft';
            $post->published_at = match ($publication['mode']) {
                'draft' => null,
                'schedule' => $publication['at'],
                default => now(),
            };
            $post->publication_announcement_pending = $publication['mode'] === 'schedule';
            $announceNow = $publication['mode'] === 'now';
        }
        if ($wasSpam) $post->is_published = false;
        if ($newVideo) $post->video_path = $newVideo;
        $post->cover_image = $finalCover;
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($post, $request): void {
                $locked = Post::query()->lockForUpdate()->findOrFail($post->id);
                abort_unless($locked->canEdit($request->user()), 403);
                $post->save();
            });
        } catch (\Throwable $exception) {
            $this->cleanupFailedImageCopies([...$newCopies, ...$newMediaPaths, $newCover, $newVideo]);
            throw $exception;
        }
        $this->syncTagRecords($post, $tags);
        if ((int) $post->user_id === (int) $request->user()->id && ! $post->quoted_post_id) {
            $this->syncSeries($post, $request->user(), $validated);
        }
        if (! $post->quoted_post_id) app(\App\Services\PostPollService::class)->syncOnUpdate($post, $request, $pollData);
        if ($announceNow) {
            app(\App\Services\PostPublicationAnnouncer::class)->announce($post, $request->user());
        }

        // Once the new paths have been committed, remove renamed originals too.
        // The shared-reference guard keeps files still used by another post.
        if ($oldCover && $oldCover !== $post->cover_image) $removedMediaPaths->push($oldCover);
        foreach ($removedMediaPaths->merge($renamedOriginals)->unique() as $path) $this->deleteUnusedPostImage($path);
        if ($oldVideo && $oldVideo !== $post->video_path) Storage::disk('public')->delete($oldVideo);

        $message = match (true) {
            $wasSpam => 'Gönderiniz spam incelemesinde. Yayına alınması için yönetici onayı bekleniyor.',
            $publication && $publication['mode'] === 'draft' => 'Taslağın kaydedildi.',
            $publication && $publication['mode'] === 'schedule' => 'Yazın '.$this->formatPublicationTime($post, $request->user()).' tarihinde yayınlanacak.',
            $publication && $publication['mode'] === 'now' => 'Yazınız yayınlandı.',
            default => 'Gönderiniz güncellendi.',
        };
        $target = $wasSpam ? route('posts.index') : route('posts.show', $post);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true, 'message' => $message, 'redirect' => $target])
                ->header('Cache-Control', 'no-store');
        }

        return redirect()->to($target)->with('status', $message);
    }

    public function togglePin(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->canPin($request->user()), 403);
        // Authorized staff and coauthors manage the original author's profile pins.
        $owner = $post->user;
        $pinned = \Illuminate\Support\Facades\DB::transaction(function () use ($owner, $post): bool {
            // Serialize pin changes and read the current subscription under the owner lock.
            $lockedOwner = \App\Models\User::query()->lockForUpdate()->findOrFail($owner->id);
            $limit = $lockedOwner->isPro() ? 3 : 1;
            $current = Post::query()->where('user_id', $owner->id)->lockForUpdate()->findOrFail($post->id);
            $pinned = ! $current->pinned_at;
            $current->forceFill(['pinned_at' => $pinned ? now() : null])->save();

            // Keep the newly pinned post and the newest remaining pins up to the limit.
            $otherPins = Post::query()->where('user_id', $owner->id)
                ->where('id', '!=', $current->id)->whereNotNull('pinned_at')
                ->orderByDesc('pinned_at')->orderByDesc('id')->lockForUpdate()->pluck('id');
            $overflow = $otherPins->slice($pinned ? $limit - 1 : $limit);
            if ($overflow->isNotEmpty()) {
                Post::query()->where('user_id', $owner->id)->whereIn('id', $overflow)->update(['pinned_at' => null]);
            }

            return $pinned;
        });
        return back()->with('status', $pinned ? 'Gönderi profiline sabitlendi.' : 'Gönderi sabitlemesi kaldırıldı.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->authorizeManage($request, $post);
        \Illuminate\Support\Facades\DB::transaction(fn () => $post->delete());

        return redirect()->route('posts.index')->with('status', 'Yazı silindi.');
    }

    public function editHistory(Request $request, Post $post): \Illuminate\Http\JsonResponse
    {
        abort_unless(Post::query()->published()->whereKey($post->id)->exists(), 404);
        abort_if($post->is_adult && ! $request->user()?->show_adult_content, 404);
        if ($request->user()) {
            abort_if($request->user()->blockedUsers()->whereKey($post->user_id)->exists()
                || $request->user()->blockedByUsers()->whereKey($post->user_id)->exists(), 404);
        }

        $validated = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        $history = \Illuminate\Support\Facades\DB::table('post_edit_histories')
            ->where('post_id', $post->id)->orderByDesc('id')
            ->paginate(20, \App\Support\SchemaFeatures::has('post_edit_histories', 'previous_text') ? ['id', 'editor_name', 'edited_at', 'previous_text'] : ['id', 'editor_name', 'edited_at'], 'page', $validated['page'] ?? 1);
        // Sürüm farkı yalnız yazıyı düzenleyebilenlere: silinen metin herkese açılmasın.
        $canCompare = $post->canEdit($request->user());

        return response()->json([
            'count' => $history->total(),
            'entries' => collect($history->items())->map(fn ($entry) => array_filter([
                'editor' => $entry->editor_name,
                'date' => \Illuminate\Support\Carbon::parse($entry->edited_at)->toIso8601String(),
                'compare_url' => $canCompare && isset($entry->previous_text) && $entry->previous_text !== null
                    ? route('posts.revision', ['post' => $post, 'revision' => $entry->id]) : null,
            ], fn ($value) => $value !== null))->values(),
            'next_page' => $history->hasMorePages() ? $history->currentPage() + 1 : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, Post $post): View
    {
        // Taslak ve zamanlanmış yazıyı yalnız düzenleyebilenler önizler; herkese 404.
        $isPreview = ! $post->is_spam && $post->isPendingPublication() && $post->canEdit($request->user());
        abort_unless($isPreview || (! $post->is_spam && $post->is_published && ! $post->is_draft && (! $post->published_at || $post->published_at->isPast())), 404);
        if ($post->advertisement_id) {
            $post->load('advertisement');
            $ad = $post->advertisement;
            $isDeliverable = $ad && $ad->status === 'approved' && $ad->starts_at?->isPast() && $ad->ends_at?->isFuture()
                && ($ad->billing_type === 'free' || ($ad->payment_status === 'paid' && $ad->spent_amount < $ad->total_budget));
            abort_unless($isDeliverable || $request->user()?->is($post->user), 404);
        }
        if ($post->is_adult && ! $request->user()?->show_adult_content) return view('posts.adult-warning');

        // Reading a post must not change its SEO modification date or invalidate the sitemap.
        if (! $isPreview) {
            Post::withoutTimestamps(fn () => $post->incrementQuietly('views'));
            app(\App\Services\PostStatsRecorder::class)->recordView($post, $request);
        }
        $post->load(['user', 'channel', 'coauthors', 'tagRecords']);
        $rssItem = RssItem::query()
            ->with('source:id,name')
            ->where('published_post_id', $post->id)
            ->first();
        $replyTo = null;
        if ($request->filled('reply_to')) {
            $replyTo = Comment::query()->where('post_id', $post->id)->whereNull('parent_id')->find($request->query('reply_to'));
            abort_unless($replyTo, 404);
        }

        $commentsQuery = $post->comments()->whereNull('parent_id')->where('is_spam', false)->with(['user', 'replies' => fn ($query) => $query->where('is_spam', false)->with('user')])
            ->withCount('reactions')->withCount(['replies' => fn ($query) => $query->where('is_spam', false)])->with(['replies' => fn ($query) => $query->where('is_spam', false)->withCount('reactions')]);
        if ($request->user()) {
            $commentsQuery->withExists(['reactions as viewer_reacted' => fn (Builder $query) => $query->where('user_id', $request->user()->id)])
                ->with(['replies' => fn ($query) => $query->where('is_spam', false)->withCount('reactions')->withExists([
                    'reactions as viewer_reacted' => fn (Builder $r) => $r->where('user_id', $request->user()->id),
                ])]);
        }
        $loadedComments = $commentsQuery->get();
        // Yazarın öne çıkardığı yorum en üstte.
        $pinnedCommentId = \App\Support\SchemaFeatures::has('posts', 'pinned_comment_id') ? (int) $post->pinned_comment_id : 0;
        if ($pinnedCommentId && $loadedComments->contains('id', $pinnedCommentId)) {
            $loadedComments = $loadedComments->sortBy(fn ($comment) => (int) $comment->id === $pinnedCommentId ? 0 : 1)->values();
        }
        $post->setRelation('comments', $loadedComments);
        $post->loadCount([
            'comments' => fn (Builder $query) => $query->where('is_spam', false),
            'reactions as likes_count' => fn (Builder $query) => $query->where('type', PostReaction::LIKE),
            'reactions as dislikes_count' => fn (Builder $query) => $query->where('type', PostReaction::DISLIKE),
        ]);
        if ($request->user()) $post->load(['reactions' => fn (Relation $query) => $query->where('user_id', $request->user()->id)]);

        $similarQuery = Post::query()->published()->where('posts.audience', 'public')->whereNull('advertisement_id')->where('posts.id', '<>', $post->id)
            ->when($request->user(), fn (Builder $query) => $query->whereNotIn('user_id', $request->user()->blockedUsers()->select('users.id'))->whereNotIn('user_id', $request->user()->blockedByUsers()->select('users.id')))
            ->when(! $request->user()?->show_adult_content, fn (Builder $query) => $query->where('is_adult', false))
            ->with(['user', 'channel', 'tagRecords'])
            ->withCount('comments')
            ->withCount([
                'reactions as likes_count' => fn (Builder $query) => $query->where('type', PostReaction::LIKE),
                'reactions as dislikes_count' => fn (Builder $query) => $query->where('type', PostReaction::DISLIKE),
            ])
            ->when($request->user(), fn (Builder $query) => $query->with(['reactions' => fn (Relation $reactions) => $reactions->where('user_id', $request->user()->id)]))
            ->orderByDesc('published_at')->orderByDesc('id');

        $similarPosts = (clone $similarQuery)
            ->when($post->channel_id, fn (Builder $query) => $query->where('channel_id', $post->channel_id))
            ->when(! $post->channel_id && $post->tagRecords->isNotEmpty(), fn (Builder $query) => $query->whereHas('tagRecords', fn (Builder $tags) => $tags->whereIn('tags.id', $post->tagRecords->pluck('id'))))
            ->limit(4)->get();
        if ($similarPosts->count() < 4 && ($post->channel_id || $post->tagRecords->isNotEmpty())) {
            $similarPosts = $similarPosts->concat((clone $similarQuery)
                ->whereNotIn('posts.id', $similarPosts->pluck('id'))
                ->limit(4 - $similarPosts->count())->get());
        }

        app(\App\Services\GoogleAnalyticsMeasurement::class)->recordApprovedSubscriptions($request);
        return view('posts.show', compact('post', 'replyTo', 'rssItem', 'similarPosts', 'isPreview'));
    }

    /** Yayın zamanı: hemen, ileri bir tarihte (zamanla) ya da taslak olarak. */
    private function publicationRules(): array
    {
        return [
            'publish_mode' => ['sometimes', 'nullable', 'in:now,schedule,draft'],
            'publish_at' => ['nullable', 'required_if:publish_mode,schedule', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /** @return array{mode: string, at: ?\Illuminate\Support\Carbon} */
    private function resolvePublication(Request $request, array $validated): array
    {
        $mode = $validated['publish_mode'] ?? 'now';
        if ($mode !== 'schedule') return ['mode' => $mode ?: 'now', 'at' => null];

        // Tarih, kullanıcının kendi saat diliminde girilir.
        $timezone = $request->user()?->timezone ?: config('app.timezone');
        try {
            $at = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', (string) $validated['publish_at'], $timezone)
                ->setTimezone(config('app.timezone'))->startOfMinute();
        } catch (\Throwable) {
            throw \Illuminate\Validation\ValidationException::withMessages(['publish_at' => 'Geçerli bir yayın tarihi seçin.']);
        }
        if ($at->lte(now()->addMinutes(2))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['publish_at' => 'Yayın zamanı en az birkaç dakika sonrası olmalı.']);
        }
        if ($at->gt(now()->addYear())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['publish_at' => 'Yayın en fazla bir yıl sonrasına zamanlanabilir.']);
        }

        return ['mode' => 'schedule', 'at' => $at];
    }

    private function formatPublicationTime(Post $post, ?\App\Models\User $viewer): string
    {
        return $post->published_at?->copy()->setTimezone($viewer?->timezone ?: config('app.timezone'))
            ->locale('tr')->translatedFormat('j F Y H:i') ?? '';
    }

    /** Seri: yazarın kendi serilerinden biri (id) ya da yeni seri adı. */
    /** PRO'ya özel yazı ve etkinlik saati alanları (2026-12-13). */
    private function communityRules(): array
    {
        return [
            'is_pro_only' => ['sometimes', 'boolean'],
            'event_enabled' => ['sometimes', 'boolean'],
            'event_starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'event_ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'event_timezone' => ['nullable', 'string', 'max:64'],
        ];
    }

    /** Göç çalışmadıysa ya da alan formda yoksa hiçbir şey değiştirmez. */
    private function communityAttributes(Request $request, array $validated, ?\App\Models\User $author, ?Post $post): array
    {
        $attributes = [];
        if (\App\Support\SchemaFeatures::has('posts', 'is_pro_only') && array_key_exists('is_pro_only', $validated)) {
            $attributes['is_pro_only'] = $request->boolean('is_pro_only') && ($author?->isPro() || $request->user()?->is_admin);
        }

        if (\App\Support\SchemaFeatures::has('posts', 'event_starts_at') && array_key_exists('event_enabled', $validated)) {
            if (! $request->boolean('event_enabled')) {
                return [...$attributes, 'event_starts_at' => null, 'event_ends_at' => null];
            }
            $timezone = (string) ($validated['event_timezone'] ?? '');
            if (! in_array($timezone, timezone_identifiers_list(), true)) {
                $timezone = $request->user()?->timezone ?: config('app.timezone');
            }
            if (blank($validated['event_starts_at'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['event_starts_at' => 'Etkinliğin başlangıç saatini seç.']);
            }
            $start = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', (string) $validated['event_starts_at'], $timezone)
                ->setTimezone(config('app.timezone'))->startOfMinute();
            $end = filled($validated['event_ends_at'] ?? null)
                ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', (string) $validated['event_ends_at'], $timezone)->setTimezone(config('app.timezone'))->startOfMinute()
                : $start->copy()->addHours(2);
            $unchanged = $post?->event_starts_at && $post->event_starts_at->equalTo($start);
            if (! $unchanged && $start->lt(now()->subMinutes(5))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['event_starts_at' => 'Etkinlik başlangıcı geçmişte olamaz.']);
            }
            if ($end->lte($start) || $end->gt($start->copy()->addDays(7))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['event_ends_at' => 'Bitiş, başlangıçtan sonra ve en çok 7 gün içinde olmalı.']);
            }
            $attributes['event_starts_at'] = $start;
            $attributes['event_ends_at'] = $end;
        }

        return $attributes;
    }

    private function seriesRules(): array
    {
        return [
            'series_id' => ['nullable', 'integer'],
            'series_title' => ['nullable', 'string', 'max:120'],
        ];
    }

    private function syncSeries(Post $post, \App\Models\User $author, array $validated): void
    {
        if (! array_key_exists('series_id', $validated) && ! array_key_exists('series_title', $validated)) return;
        $series = null;
        $title = trim((string) ($validated['series_title'] ?? ''));
        if (filled($validated['series_id'] ?? null)) {
            $series = $author->postSeries()->find((int) $validated['series_id']);
        } elseif ($title !== '') {
            $series = $author->postSeries()->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->first()
                ?? \App\Models\PostSeries::createFor($author, $title);
        }

        if ((int) $post->series_id === (int) $series?->id) return;
        $post->forceFill([
            'series_id' => $series?->id,
            'series_position' => $series ? ((int) Post::query()->where('series_id', $series->id)->max('series_position')) + 1 : null,
        ])->saveQuietly();
    }

    private function resolvePostImageBlocks(string $body, array $allowedPaths, array $newPaths, array $renamedPaths = []): string
    {
        $data = json_decode($body, true);
        if (! is_array($data) || ! is_array($data['blocks'] ?? null)) return $body;

        $seen = [];
        $blocks = [];
        foreach ($data['blocks'] as $block) {
            if (! is_array($block) || ($block['type'] ?? '') !== 'postImage') {
                $blocks[] = $block;
                continue;
            }
            $path = $block['data']['path'] ?? null;
            $index = $block['data']['uploadIndex'] ?? null;
            if (is_int($index)) $path = $newPaths[$index] ?? null;
            elseif (is_string($path)) $path = $renamedPaths[$path] ?? $path;
            if (! is_string($path) || ! in_array($path, $allowedPaths, true) || isset($seen[$path])) continue;
            $seen[$path] = true;
            $alt = $block['data']['alt'] ?? '';
            $caption = $block['data']['caption'] ?? '';
            $block['data'] = ['path' => $path, 'isAdult' => ($block['data']['isAdult'] ?? false) === true];
            if (is_string($alt) && ($alt = Post::normalizeImageAlt($alt)) !== '') {
                $block['data']['alt'] = $alt;
            }
            if (is_string($caption) && ($caption = Post::normalizeImageAlt($caption)) !== '') {
                $block['data']['caption'] = $caption;
            }
            $blocks[] = $block;
        }
        $data['blocks'] = $blocks;

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** The resolved image blocks can only refer to this post's retained or newly uploaded files. */
    private function orderedGalleryPaths(string $body, array $allowedPaths): array
    {
        $data = json_decode($body, true);
        $blocks = is_array($data) && is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
        $ordered = [];
        foreach ($blocks as $block) {
            if (! is_array($block) || ($block['type'] ?? null) !== 'postImage') continue;
            $path = $block['data']['path'] ?? null;
            if (is_string($path) && in_array($path, $allowedPaths, true) && ! in_array($path, $ordered, true)) {
                $ordered[] = $path;
            }
        }
        // Keep unreferenced attachments in their original relative order; sorting never deletes images.
        return array_values(array_unique([...$ordered, ...$allowedPaths]));
    }

    /** Keep cover metadata bound to the actual saved cover, never a client-supplied path. */
    private function applyCoverSeo(string $body, ?string $cover, array $validated, ?Post $previous = null): string
    {
        $meta = [];
        if ($cover) {
            foreach (['alt', 'caption'] as $key) {
                $field = 'cover_'.$key;
                $value = array_key_exists($field, $validated)
                    ? ($validated[$field] ?? '')
                    : ($previous?->coverSeoValue($key) ?? '');
                $value = Post::normalizeImageAlt($value);
                if ($value !== '') $meta[$key] = $value;
            }
        }
        $data = json_decode($body, true);
        if (! is_array($data) || ! is_array($data['blocks'] ?? null)) {
            if ($meta === []) return $body;
            // Plain-text editor fallback: retain the text as escaped paragraphs.
            $data = ['blocks' => array_map(fn ($paragraph) => [
                'type' => 'paragraph', 'data' => ['text' => nl2br(e($paragraph))],
            ], preg_split('/\\R{2,}/', trim($body)) ?: [])];
        }
        unset($data['coverSeo']);
        if ($meta !== []) $data['coverSeo'] = ['path' => $cover] + $meta;

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function postUploadMessages(): array
    {
        return [
            'title.required' => 'Gönderi başlığını yazın.',
            'title.max' => 'Başlık en fazla 255 karakter olabilir.',
            'body.required' => 'Gönderi içeriğini yazın.',
            'body.max' => 'Gönderi çok uzun. İçeriği kısaltıp tekrar deneyin.',
            'excerpt.required' => 'Gönderinin kısa açıklaması oluşturulamadı. İçeriği kontrol edin.',
            'cover_image.uploaded' => 'Kapak görseli yüklenemedi. Dosyayı ve boyutunu (en fazla 5 MB) kontrol edin.',
            'cover_image.image' => 'Kapak için geçerli bir görsel seçin.',
            'cover_image.mimes' => 'Kapak görseli JPG, PNG, GIF veya WEBP biçiminde olmalıdır.',
            'cover_image.max' => 'Kapak görseli en fazla 5 MB olabilir.',
            'media.max' => 'Bir seferde en fazla 10 görsel yükleyebilirsiniz.',
            'media.*.uploaded' => 'Galeriye eklenen :position. görsel yüklenemedi. Dosyayı ve boyutunu kontrol edin.',
            'media.*.image' => 'Galeriye eklenen :position. dosya geçerli bir görsel değil.',
            'media.*.mimes' => 'Galeriye eklenen :position. görsel JPG, PNG, GIF veya WEBP olmalıdır.',
            'media.*.max' => 'Galeriye eklenen :position. görsel en fazla 5 MB olabilir.',
            'video_file.uploaded' => 'Video yüklenemedi. Dosyayı ve sunucunun yükleme sınırını kontrol edin.',
            'video_file.file' => 'Geçerli bir video dosyası seçin.',
            'video_file.mimetypes' => 'Video MP4, WEBM, MOV veya MKV biçiminde olmalıdır.',
            'video_file.max' => 'Video en fazla 100 MB olabilir.',
            'video_url.url' => 'Geçerli bir video bağlantısı girin.',
        ];
    }

    /**
     * Upload all new files or reject the submission with a field-specific error.
     * Remove only files created during this attempt if a later upload fails.
     */
    private function storePostUploads(Request $request): array
    {
        $stored = [];
        $field = 'video_file';
        $filenames = $this->requestedGalleryFilenames((string) $request->input('body', ''));
        try {
            $video = $request->file('video_file');
            $videoPath = $video ? $video->store('posts/videos', 'public') : null;
            if ($video && ! $videoPath) {
                throw new \RuntimeException('Post video storage failed.');
            }
            if ($videoPath) $stored[] = $videoPath;

            $field = 'cover_image';
            $cover = $request->file('cover_image');
            $coverPath = $cover ? $this->storePostImage($cover, 'posts', $request->input('cover_filename')) : null;
            if ($cover && ! $coverPath) {
                throw new \RuntimeException('Post cover storage failed.');
            }
            if ($coverPath) $stored[] = $coverPath;

            $mediaPaths = [];
            foreach (array_values($request->file('media', [])) as $index => $file) {
                $field = 'media.'.$index;
                $path = $this->storePostImage($file, 'posts/gallery', $filenames['upload'][$index] ?? null);
                if (! $path) {
                    throw new \RuntimeException('Post gallery storage failed.');
                }
                $stored[] = $path;
                $mediaPaths[] = $path;
            }

            return [$videoPath, $coverPath, $mediaPaths];
        } catch (\Throwable $exception) {
            report($exception);
            foreach ($stored as $path) {
                try {
                    Storage::disk('public')->delete($path);
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }
            $label = match ($field) {
                'video_file' => 'Video',
                'cover_image' => 'Kapak görseli',
                default => ((int) substr($field, 6) + 1).'. galeri görseli',
            };
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => $label.' sunucuya kaydedilemedi. Bir süre sonra yeniden deneyin.',
            ]);
        }
    }

    private function storePostImage(\Illuminate\Http\UploadedFile $file, string $directory, ?string $filename = null): string|false
    {
        $dimensions = @getimagesize($file->getPathname());
        if ($dimensions && $dimensions[1] > 0 && abs($dimensions[0] / $dimensions[1] - 2) <= 0.035) {
            $header = @file_get_contents($file->getPathname(), false, null, 0, 262144) ?: '';
            $isSphere = str_starts_with($file->getClientOriginalName(), 'ografi-360-')
                || (str_contains($header, 'GPano:ProjectionType') && str_contains($header, 'equirectangular')
                    && ! str_contains($header, 'GPano:CroppedAreaLeftPixels="1"'));
            if ($isSphere) {
                $name = $this->seoImageFilename($filename, $file->extension(), true);
                return $file->storeAs($directory, $name ?: 'ografi-360-'.Str::uuid().'.'.$file->extension(), 'public');
            }
        }

        $name = $this->seoImageFilename($filename, $file->extension());
        return $name ? $file->storeAs($directory, $name, 'public') : $file->store($directory, 'public');
    }

    /** Requested names are transient: only the saved storage path is persisted. */
    private function requestedGalleryFilenames(string $body): array
    {
        $names = ['upload' => [], 'path' => []];
        $data = json_decode($body, true);
        foreach (is_array($data['blocks'] ?? null) ? $data['blocks'] : [] as $block) {
            if (! is_array($block) || ($block['type'] ?? '') !== 'postImage') continue;
            $name = data_get($block, 'data.filename');
            if (! is_string($name) || trim($name) === '') continue;
            $index = data_get($block, 'data.uploadIndex');
            $path = data_get($block, 'data.path');
            if (is_int($index) && $index >= 0 && $index < 10) $names['upload'][$index] ??= $name;
            elseif (is_string($path)) $names['path'][$path] ??= $name;
        }
        return $names;
    }

    private function seoImageSlug(?string $name): string
    {
        if (blank($name)) return '';
        $name = preg_replace('/\.(?:jpe?g|png|gif|webp)$/i', '', trim($name));
        $slug = trim(Str::limit(Str::slug(Str::limit($name, 100, '')), 80, ''), '-');
        if ($slug === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Görsel dosya adında en az bir harf veya rakam kullanın.']);
        }
        return $slug;
    }

    private function seoImageFilename(?string $name, string $extension, bool $panorama = false): ?string
    {
        $slug = $this->seoImageSlug($name);
        if ($slug === '') return null;
        if ($panorama && ! str_starts_with($slug, 'ografi-360-')) $slug = 'ografi-360-'.$slug;
        return $slug.'-'.substr(str_replace('-', '', (string) Str::uuid()), 0, 12).'.'.$extension;
    }

    /** Stage a copy before saving new paths; the unreferenced original is removed after commit. */
    private function copyPostImageWithSeoName(string $value, string $name): string
    {
        $slug = $this->seoImageSlug($name);
        $path = ltrim($value, '/');
        if (str_starts_with($path, 'storage/')) $path = substr($path, 8);
        if (! preg_match('~\Aposts/(?:gallery/)?[A-Za-z0-9_-][A-Za-z0-9_.-]*\.(?:jpe?g|png|gif|webp)\z~i', $path) || str_contains($path, '..')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Yalnızca OgraFi’ye yüklenen görsellerin dosya adı değiştirilebilir.']);
        }
        $stem = pathinfo($path, PATHINFO_FILENAME);
        $panorama = str_starts_with($stem, 'ografi-360-');
        $expected = $panorama && ! str_starts_with($slug, 'ografi-360-') ? 'ografi-360-'.$slug : $slug;
        if ($stem === $expected || preg_match('/^'.preg_quote($expected, '/').'-[a-f0-9]{12}$/D', $stem)) return $value;

        $target = dirname($path).'/'.$this->seoImageFilename($name, pathinfo($path, PATHINFO_EXTENSION), $panorama);
        try {
            if (! Storage::disk('public')->exists($path) || ! Storage::disk('public')->copy($path, $target)) {
                throw new \RuntimeException('SEO image copy failed.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->cleanupFailedImageCopies([$target]);
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Görselin SEO dosya adı kaydedilemedi. Lütfen tekrar deneyin.']);
        }
        return $target;
    }

    private function cleanupFailedImageCopies(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private function deleteUnusedPostImage(string $value): void
    {
        // External RSS/remote images and unrelated storage paths are not owned uploads.
        if (filter_var($value, FILTER_VALIDATE_URL)) return;
        $path = ltrim($value, '/');
        if (str_starts_with($path, 'storage/')) $path = substr($path, 8);
        if (! preg_match('~\Aposts/(?:gallery/)?[A-Za-z0-9_-][A-Za-z0-9_.-]*\.(?:jpe?g|png|gif|webp)\z~i', $path) || str_contains($path, '..')) return;

        $aliases = [$path, '/'.$path, 'storage/'.$path, '/storage/'.$path, asset('storage/'.$path)];
        $referenced = Post::query()->where(function (Builder $query) use ($aliases): void {
            $query->whereIn('cover_image', $aliases);
            foreach ($aliases as $alias) $query->orWhereJsonContains('media', $alias);
        })->exists();

        if (! $referenced && ! Storage::disk('public')->delete($path)) {
            report(new \RuntimeException('Removed post image could not be deleted: '.$path));
        }
    }

    /** Gönderi başına etiket sınırı. Sınırdan önce yazılmış yazılar, yeni etiket eklenmedikçe eski etiketleriyle düzenlenebilir. */
    private function ensureTagLimit(string $input, ?Post $post = null): void
    {
        $tags = $this->parseTags($input);
        if (count($tags) <= Post::MAX_TAGS) return;
        $lower = fn (array $names) => array_map(fn ($name) => mb_strtolower((string) $name), $names);
        if ($post && array_diff($lower($tags), $lower((array) $post->tags)) === []) return;

        throw \Illuminate\Validation\ValidationException::withMessages(['tags' => 'Bir gönderiye en fazla '.Post::MAX_TAGS.' etiket ekleyebilirsin.']);
    }

    /** Göç çalışmadıysa ya da alan formda yoksa mevcut değer korunur. */
    private function aiDisclosure(Request $request): array
    {
        return $request->has('ai_content_disclosure') && \App\Support\SchemaFeatures::has('posts', 'ai_generated')
            ? ['ai_generated' => $request->boolean('ai_content_disclosure')]
            : [];
    }

    private function parseTags(string $input): array
    {
        // Accept both comma-separated tags and hashtag input such as
        // "#Atatürk #Tarih #Cumhuriyet" without saving the whole line as one tag.
        $parts = preg_split('/\s*,\s*|\s+(?=#)/u', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)
            ->map(fn (string $tag) => trim($tag, " \t\n\r\0\x0B#"))
            ->filter()
            // Keep individual values within the tags.name column limit.
            ->map(fn (string $tag) => mb_substr($tag, 0, 100))
            ->unique(fn (string $tag) => mb_strtolower($tag))
            ->take(20)
            ->values()
            ->all();
    }

    private function syncTagRecords(Post $post, array $names): void
    {
        $ids = [];
        foreach ($names as $name) {
            $slug = Str::slug($name);
            if ($slug === '') continue;
            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => $name]);
            $ids[] = $tag->id;
        }
        $post->tagRecords()->sync($ids);
    }

    private function setViewerReactions($paginator): void
    {
        $paginator->getCollection()->each(function (Post $post): void {
            if ($post->relationLoaded('reactions')) $post->setAttribute('viewer_reaction', $post->reactions->first()?->type);
        });
    }

    private function authorizeManage(Request $request, Post $post): void
    {
        abort_unless($request->user() && ($request->user()->is_admin || $request->user()->is($post->user)), 403);
    }
}
