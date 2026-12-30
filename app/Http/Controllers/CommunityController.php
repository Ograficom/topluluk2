<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\SitePage;
use App\Models\SupportTicket;
use App\Models\Tag;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use App\Services\AdminNotificationService;
use App\Services\ContactSpamProtection;
use App\Services\ContactEmailVerification;
use App\Services\UserNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class CommunityController extends Controller
{
    public function subscriptions(Request $request): View
    {
        $viewer = $request->user();
        $channels = $viewer->channels()->withCount('subscribers')->orderBy('name')->get();
        $authors = $viewer->following()->withCount('posts')->orderBy('name')->get();
        $tags = $viewer->followedTags()->withCount(['posts' => fn (Builder $query) => $query->published()])->orderBy('name')->get();
        return view('community.subscriptions', compact('channels', 'authors', 'tags'));
    }

    public function toggleChannelSubscription(Request $request, Channel $channel): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless($channel->is_active, 404);
        $subscriptions = $request->user()->channels();
        if ($request->has('notifications')) {
            $request->validate(['notifications' => ['required', 'boolean']]);
            abort_unless($subscriptions->whereKey($channel->id)->exists(), 403);
            $user = $request->user();
            $preferences = $user->notification_preferences ?? [];
            $muted = array_map('intval', (array) ($preferences['muted_channels'] ?? []));
            $enabled = $request->boolean('notifications');
            $preferences['muted_channels'] = array_values(array_unique($enabled
                ? array_diff($muted, [$channel->id])
                : array_merge($muted, [$channel->id])));
            $user->forceFill(['notification_preferences' => $preferences])->save();
            return response()->json(['notifications' => $enabled]);
        }
        if ($subscriptions->whereKey($channel->id)->exists()) {
            $subscriptions->detach($channel->id);
            $message = 'Kanal aboneliği kaldırıldı.';
        } else {
            $subscriptions->syncWithoutDetaching([$channel->id]);
            $message = 'Kanala abone oldunuz.';
        }
        if ($request->expectsJson()) {
            return response()->json(['subscribed' => $request->user()->channels()->whereKey($channel->id)->exists(), 'message' => $message]);
        }
        return back()->with('status', $message);
    }

    public function following(Request $request): View
    {
        $viewer = $request->user();
        // Takip edilen yazarların yazıları ve takip edilen etiketlerdeki yazılar.
        $posts = $this->postQuery($viewer)->where(fn (Builder $query) => $query
                ->whereIn('posts.user_id', $viewer->following()->select('users.id'))
                ->orWhereHas('tagRecords', fn (Builder $tags) => $tags->whereIn('tags.id', $viewer->followedTags()->select('tags.id'))))
            ->latest('published_at')->paginate(10)->withQueryString();
        $this->setViewerReactions($posts);
        return view('community.following', compact('posts'));
    }

    public function favorites(Request $request): View
    {
        $viewer = $request->user();
        $folders = $viewer->bookmarkFolders()->withCount('posts')->get();
        $activeFolder = $request->filled('klasor') ? $folders->firstWhere('slug', (string) $request->query('klasor')) : null;
        abort_if($request->filled('klasor') && ! $activeFolder, 404);

        $bookmarkIds = \Illuminate\Support\Facades\DB::table('post_bookmarks')->select('post_id')->where('user_id', $viewer->id)
            ->when($activeFolder, fn ($query) => $query->where('bookmark_folder_id', $activeFolder->id));
        $posts = $this->postQuery($viewer)->whereIn('posts.id', $bookmarkIds)
            ->latest('published_at')->paginate(10)->withQueryString();
        $this->setViewerReactions($posts);
        // Her kartın hangi klasörde olduğu (Klasöre taşı seçimi için).
        $postFolders = \Illuminate\Support\Facades\DB::table('post_bookmarks')->where('user_id', $viewer->id)
            ->whereIn('post_id', $posts->pluck('id'))->pluck('bookmark_folder_id', 'post_id')->all();
        $totalBookmarks = $viewer->bookmarks()->count();
        // Sosyal medyadan gelen kayıtlı reels ilk sayfada üstte durur; klasör açıksa yalnız o klasördekiler.
        $savedReels = $posts->onFirstPage() ? \App\Support\ReelFeed::saved($viewer, $activeFolder?->id) : collect();
        $reelCounts = \App\Support\ReelFeed::folderable() ? \Illuminate\Support\Facades\DB::table('reel_bookmarks')->where('user_id', $viewer->id)
            ->whereNotNull('bookmark_folder_id')->groupBy('bookmark_folder_id')->selectRaw('bookmark_folder_id, count(*) as aggregate')->pluck('aggregate', 'bookmark_folder_id') : collect();

        return view('posts.favorites', compact('posts', 'folders', 'activeFolder', 'postFolders', 'totalBookmarks', 'savedReels', 'reelCounts'));
    }

    public function toggleBookmark(Request $request, Post $post): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless($post->is_published && (! $post->published_at || $post->published_at->isPast()), 404);
        $bookmarks = $request->user()->bookmarks();
        if ($bookmarks->whereKey($post->id)->exists()) {
            $bookmarks->detach($post->id);
            $message = 'Yazı favorilerinden kaldırıldı.';
        } else {
            $bookmarks->syncWithoutDetaching([$post->id]);
            $message = 'Yazı favorilerine eklendi.';
        }
        if ($request->expectsJson()) {
            return response()->json(['bookmarked' => $bookmarks->whereKey($post->id)->exists(), 'message' => $message]);
        }
        return back()->with('status', $message);
    }

    public function toggleFollow(Request $request, User $target): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $viewer = $request->user();
        abort_if($viewer->is($target), 422, 'Kendi hesabınızı takip edemezsiniz.');
        abort_if($viewer->blockedUsers()->whereKey($target->id)->exists() || $viewer->blockedByUsers()->whereKey($target->id)->exists(), 403, 'Engellenmiş hesaplar arasında takip işlemi yapılamaz.');
        if ($request->has('notifications')) {
            $request->validate(['notifications' => ['required', 'boolean']]);
            abort_unless($viewer->following()->whereKey($target->id)->exists(), 403);
            $preferences = $viewer->notification_preferences ?? [];
            $muted = array_map('intval', (array) ($preferences['muted_authors'] ?? []));
            $enabled = $request->boolean('notifications');
            $preferences['muted_authors'] = array_values(array_unique($enabled
                ? array_diff($muted, [$target->id])
                : array_merge($muted, [$target->id])));
            $viewer->forceFill(['notification_preferences' => $preferences])->save();
            if ($request->expectsJson()) {
                return response()->json(['notifications' => $enabled]);
            }
            return back()->with('status', $enabled ? 'Bildirimler açıldı.' : 'Bildirimler kapatıldı.');
        }
        if ($viewer->following()->whereKey($target->id)->exists()) {
            $viewer->following()->detach($target->id);
            $message = 'Takip bırakıldı.';
        } else {
            $preferences = $viewer->notification_preferences ?? [];
            $preferences['muted_authors'] = array_values(array_unique(array_merge(
                array_map('intval', (array) ($preferences['muted_authors'] ?? [])), [(int) $target->id]
            )));
            $viewer->forceFill(['notification_preferences' => $preferences])->save();
            $viewer->following()->syncWithoutDetaching([$target->id]);
            UserNotificationService::send(
                $target,
                'followers',
                'Yeni takipçi',
                $viewer->displayName().' seni takip etmeye başladı.',
                $viewer->username ? '/@'.$viewer->username : '/users/'.$viewer->id,
            );
            $message = 'Kullanıcı takip ediliyor.';
            // Takipçi sayısı rozetleri (koleksiyon): takip akışını hiçbir koşulda bozmaz.
            try {
                app(\App\Services\CollectibleService::class)->checkUser($target, true, ['followers_count']);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        if ($request->expectsJson()) {
            $following = $viewer->following()->whereKey($target->id)->exists();
            return response()->json(['following' => $following, 'notifications' => false, 'message' => $message]);
        }
        return back()->with('status', $message);
    }

    public function reportProfile(Request $request, User $target): RedirectResponse
    {
        $viewer = $request->user();
        abort_if($viewer->is($target), 422);
        $reasons = [
            'unsolicited_email' => 'İstenmeyen e-posta',
            'insult' => 'Hakaret',
            'legal_violation' => 'Kanun ihlali',
            'pornographic_content' => 'Pornografik içerik',
            'violence' => 'Şiddet',
            'copyright' => 'Telif hakkı',
            'misrepresentation' => 'Yanlış beyan',
            'politics' => 'Politika',
            'neuro_content' => 'Nöro içerik',
            'other' => 'Diğer',
        ];
        $validated = $request->validate([
            'reason' => ['required', \Illuminate\Validation\Rule::in(array_keys($reasons))],
        ]);
        $ticket = SupportTicket::create([
            'user_id' => $viewer->id,
            'name' => $viewer->displayName(),
            'email' => $viewer->email,
            'subject' => 'Profil bildirimi #'.$target->id,
            'department' => 'support',
            'message' => "Bildirilen kullanıcı: ".$target->displayName()." (#".$target->id.")\n"
                ."Profil: ".route('profiles.show', $target)."\n"
                ."Neden: ".$reasons[$validated['reason']],
            'attachments' => [],
            'status' => SupportTicket::STATUS_NEW,
        ]);
        try {
            AdminNotificationService::sendToAdmins(
                'Yeni profil bildirimi',
                $ticket->subject,
                \App\Filament\Resources\SupportTickets\SupportTicketResource::getUrl(),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
        return back()->with('status', 'Bildirimin alındı. İnceleme için yönetime iletildi.');
    }

    public function startConversation(Request $request, User $recipient): RedirectResponse
    {
        $viewer = $request->user();
        abort_if($viewer->is($recipient), 422, 'Kendinize mesaj gönderemezsiniz.');
        abort_if($viewer->blockedUsers()->whereKey($recipient->id)->exists() || $viewer->blockedByUsers()->whereKey($recipient->id)->exists(), 403, 'Engellenmiş hesaplara mesaj gönderilemez.');
        $conversation = Conversation::query()
            ->whereHas('participants', fn (Builder $query) => $query->where('users.id', $viewer->id))
            ->whereHas('participants', fn (Builder $query) => $query->where('users.id', $recipient->id))
            ->withCount('participants')->get()
            ->first(fn (Conversation $item): bool => (int) $item->participants_count === 2);
        if (! $conversation) {
            $conversation = Conversation::create(['created_by' => $viewer->id]);
            $conversation->participants()->attach([$viewer->id, $recipient->id]);
        }
        return redirect()->route('messenger.show', $conversation);
    }

    public const DAILY_MESSAGE_LIMIT = 50;

    private function messageUsageDay(): string
    {
        return now('Europe/Istanbul')->toDateString();
    }

    private function dailyMessageUsage(User $user, string $day): int
    {
        $stored = DB::table('daily_message_usage')->where('user_id', $user->id)->where('usage_day', $day)->value('sent_count');
        if ($stored !== null) {
            return (int) $stored;
        }
        $start = \Illuminate\Support\Carbon::parse($day, 'Europe/Istanbul')->startOfDay();
        return Message::query()->where('user_id', $user->id)
            ->where('created_at', '>=', $start->copy()->utc())
            ->where('created_at', '<', $start->copy()->addDay()->utc())->count();
    }

    public function messenger(Request $request): View
    {
        $viewer = $request->user();
        $conversations = $viewer->conversations()
            ->with(['participants' => fn ($query) => $query->where('users.id', '<>', $viewer->id), 'latestMessage.user'])
            ->withCount([
                'messages',
                'messages as unread_count' => fn ($query) => $query
                    ->where('user_id', '<>', $viewer->id)
                    ->whereNull('read_at'),
            ])
            ->orderByDesc('conversations.updated_at')
            ->paginate(20);
        $messageUsageCount = $this->dailyMessageUsage($viewer, $this->messageUsageDay());
        $messageUsagePercent = min(100, (int) round(($messageUsageCount / self::DAILY_MESSAGE_LIMIT) * 100));
        return view('messenger.index', compact('conversations', 'messageUsageCount', 'messageUsagePercent'));
    }

    public function conversationAction(Request $request, Conversation $conversation): RedirectResponse
    {
        $viewer = $request->user();
        abort_unless($conversation->participants()->where('users.id', $viewer->id)->exists(), 404);
        $validated = $request->validate(['action' => ['required', 'in:read,unread,delete']]);

        if ($validated['action'] === 'read') {
            $conversation->messages()->where('user_id', '<>', $viewer->id)->whereNull('read_at')->update(['read_at' => now()]);
            $conversation->participants()->updateExistingPivot($viewer->id, ['last_read_at' => now()]);
            return back()->with('status', 'Konuşma okundu olarak işaretlendi.');
        }

        if ($validated['action'] === 'unread') {
            $latestIncoming = $conversation->messages()->where('user_id', '<>', $viewer->id)->latest('created_at')->first();
            if ($latestIncoming) {
                $latestIncoming->update(['read_at' => null]);
                $conversation->participants()->updateExistingPivot($viewer->id, ['last_read_at' => null]);
            }
            return back()->with('status', 'Konuşma okunmamış olarak işaretlendi.');
        }

        $conversation->participants()->detach($viewer->id);
        return redirect()->route('messenger.index')->with('status', 'Konuşma mesaj listenden kaldırıldı.');
    }

    public function showConversation(Request $request, Conversation $conversation): View
    {
        $viewer = $request->user();
        abort_unless($conversation->participants()->where('users.id', $viewer->id)->exists(), 404);
        $conversation->messages()->where('user_id', '<>', $viewer->id)->whereNull('read_at')->update(['read_at' => now()]);
        $conversation->participants()->updateExistingPivot($viewer->id, ['last_read_at' => now()]);
        $conversation->load(['participants' => fn ($query) => $query->where('users.id', '<>', $viewer->id)]);
        $other = $conversation->participants->first();
        // Pages run from oldest to newest; without a page number the conversation opens on its newest page.
        $messageCount = $conversation->messages()->count();
        $newestPage = max(1, (int) ceil($messageCount / 50));
        $messages = $conversation->messages()->with('user')->paginate(50, ['*'], 'page', $request->has('page') ? null : $newestPage, $messageCount);
        $messageUsageCount = $this->dailyMessageUsage($viewer, $this->messageUsageDay());
        $messageUsagePercent = min(100, (int) round(($messageUsageCount / self::DAILY_MESSAGE_LIMIT) * 100));
        return view('messenger.show', compact('conversation', 'other', 'messages', 'messageUsageCount', 'messageUsagePercent'));
    }

    public function sendMessage(Request $request, Conversation $conversation): RedirectResponse
    {
        $viewer = $request->user();
        abort_unless($conversation->participants()->where('users.id', $viewer->id)->exists(), 404);
        $data=$request->validate(['body'=>['nullable','string','max:5000'],'attachment'=>['nullable','file','max:10240'],'gif_url'=>['nullable','url','max:2048']]);
        abort_if(!filled($data['body']??null)&&!$request->hasFile('attachment')&&!filled($data['gif_url']??null),422,'Mesaj, dosya veya GIF eklemelisiniz.');
        $recipient=$conversation->participants()->where('users.id','<>',$viewer->id)->first();
        abort_if($recipient&&($viewer->blockedUsers()->whereKey($recipient->id)->exists()||$viewer->blockedByUsers()->whereKey($recipient->id)->exists()),403,'Bu kullanıcıyla mesajlaşma engellenmiş.');
        $body = trim((string) ($data['body'] ?? ''));
        $attrs = ['user_id' => $viewer->id, 'body' => $body === '' ? null : $body];
        if(filled($data['gif_url']??null)){$host=parse_url($data['gif_url'],PHP_URL_HOST);abort_unless($host&&(str_ends_with($host,'.giphy.com')||$host==='giphy.com'),422,'Geçersiz GIF adresi.');$attrs['gif_url']=$data['gif_url'];}
        // Serialize sends per user so concurrent requests cannot exceed the daily quota.
        try {
            $message = DB::transaction(function () use ($viewer, $conversation, $request, &$attrs) {
                $sender = User::query()->whereKey($viewer->id)->lockForUpdate()->firstOrFail();
                $day = $this->messageUsageDay();
                $used = $this->dailyMessageUsage($sender, $day);
                if (! $sender->isPro() && $used >= self::DAILY_MESSAGE_LIMIT) {
                    throw ValidationException::withMessages(['body' => 'Günlük 50 mesaj hakkınız doldu. Yarın tekrar mesaj gönderebilir veya Pro ile sınırsız mesaj hakkı kullanabilirsiniz.']);
                }
                // Store attachments only after quota and content validation.
                if ($request->hasFile('attachment')) {
                    $file = $request->file('attachment');
                    $attrs['attachment_path'] = $file->store('messages', 'local');
                    $attrs['attachment_name'] = $file->getClientOriginalName();
                    $attrs['attachment_mime'] = $file->getMimeType();
                    $attrs['attachment_size'] = $file->getSize();
                }
                $message = $conversation->messages()->create($attrs);
                DB::table('daily_message_usage')->updateOrInsert(
                    ['user_id' => $sender->id, 'usage_day' => $day],
                    ['sent_count' => $used + 1]
                );

                return $message;
            });
        } catch (Throwable $exception) {
            if (filled($attrs['attachment_path'] ?? null)) {
                Storage::disk('local')->delete($attrs['attachment_path']);
            }

            throw $exception;
        }
        $conversation->touch();

        if ($recipient) {
            UserNotificationService::send(
                $recipient,
                'messages',
                'Yeni mesaj',
                $viewer->displayName().' sana yeni bir mesaj gönderdi.',
                route('messenger.show', $conversation),
                $viewer->displayName(),
                $request->hasFile('attachment')
                    ? 'Sana bir dosya gönderdi.'
                    : (filled($message->gif_url) ? 'Sana bir GIF gönderdi.' : 'Sana bir mesaj yazdı.'),
            );

            UserNotificationService::notifyMentions(
                $viewer,
                (string) ($message->body ?? ''),
                route('messenger.show', $conversation),
            );
        }

        return redirect()->route('messenger.show', $conversation);
    }

    public function searchGifs(Request $request)
    {
        $data=$request->validate(['q'=>['required','string','min:2','max:80']]);$key=config('services.giphy.key');abort_unless(filled($key),503,'GIF servisi yapılandırılmamış.');
        $response=Http::timeout(8)->get('https://api.giphy.com/v1/gifs/search',['api_key'=>$key,'q'=>$data['q'],'limit'=>18,'rating'=>'pg-13','lang'=>'tr']);
        if(!$response->successful())return response()->json(['results'=>[]],502);
        $results=collect($response->json('data',[]))->map(function(array $gif):?array{$preview=$gif['images']['fixed_width_small']['url']??$gif['images']['fixed_width']['url']??null;$url=$gif['images']['original']['url']??null;return $preview&&$url?['preview'=>$preview,'url'=>$url,'title'=>$gif['title']??'GIF']:null;})->filter()->values();
        return response()->json(['results'=>$results]);
    }
    public function downloadMessageAttachment(Request $request,Conversation $conversation,Message $message)
    {
        abort_unless($conversation->participants()->where('users.id',$request->user()->id)->exists(),404);abort_unless((int)$message->conversation_id===(int)$conversation->id&&filled($message->attachment_path),404);abort_unless(Storage::disk('local')->exists($message->attachment_path),404);
        return Storage::disk('local')->download($message->attachment_path,$message->attachment_name?:basename($message->attachment_path));
    }

    public function updateMessage(Request $request, Conversation $conversation, Message $message): RedirectResponse
    {
        abort_unless($conversation->participants()->where('users.id', $request->user()->id)->exists(), 404);
        abort_unless((int) $message->conversation_id === (int) $conversation->id && (int) $message->user_id === (int) $request->user()->id, 403);
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $message->update(['body' => trim($validated['body'])]);
        return redirect()->route('messenger.show', $conversation)->with('status', 'Mesaj güncellendi.');
    }

    public function deleteMessage(Request $request, Conversation $conversation, Message $message): RedirectResponse
    {
        abort_unless($conversation->participants()->where('users.id', $request->user()->id)->exists(), 404);
        abort_unless((int) $message->conversation_id === (int) $conversation->id && (int) $message->user_id === (int) $request->user()->id, 403);
        $message->delete();
        return redirect()->route('messenger.show', $conversation)->with('status', 'Mesaj silindi.');
    }

    public function latestPosts(Request $request): View
    {
        $posts = $this->postQuery($request->user())->latest('published_at')->paginate(15)->withQueryString();
        $this->setViewerReactions($posts);
        return view('pages.latest-posts', compact('posts'));
    }

    public function latestComments(Request $request): View
    {
        $viewer = $request->user();
        $comments = Comment::query()->where('is_spam', false)->with(['user', 'post', 'replies' => fn ($query) => $query->where('is_spam', false)->with('user')])->withCount(['reactions', 'replies' => fn ($query) => $query->where('is_spam', false)])
            ->whereHas('post', fn (Builder $query) => $query->published()
                ->when(! $viewer?->show_adult_content, fn (Builder $q) => $q->where('is_adult', false))
                ->when($viewer, fn (Builder $q) => $q->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                    ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id'))))
            ->when($viewer, fn (Builder $query) => $query->withExists(['reactions as viewer_reacted' => fn (Builder $r) => $r->where('user_id', $viewer->id)])
                ->with(['replies' => fn ($replies) => $replies->where('is_spam', false)->withCount('reactions')
                    ->withExists(['reactions as viewer_reacted' => fn (Builder $r) => $r->where('user_id', $viewer->id)])]))
            ->whereNull('parent_id')->latest()->paginate(30)->withQueryString();
        return view('pages.latest-comments', compact('comments'));
    }

    public function moderateLatestComments(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);
        $validated = $request->validate([
            'action' => ['required', 'in:delete'],
            'selected_comments' => ['required', 'array', 'min:1', 'max:100'],
            'selected_comments.*' => ['integer', 'distinct', 'exists:comments,id'],
        ]);
        Comment::query()->whereIn('id', $validated['selected_comments'])->delete();
        return back()->with('status', 'Seçilen yorumlar silindi.');
    }

    public function tags(): View
    {
        $tags = Tag::query()->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->having('posts_count', '>', 0)->orderByDesc('posts_count')->limit(150)->get();
        return view('pages.tags', compact('tags'));
    }

    public function tag(Request $request, string $tag): View|RedirectResponse
    {
        $tagRecord = Tag::query()->where('slug', $tag)->orWhere('name', $tag)->firstOrFail();
        if ($request->routeIs('legacy.tag') || $tag !== $tagRecord->slug) {
            return redirect()->route('tags.show', ['tag' => $tagRecord->slug] + $request->query(), 301);
        }
        $posts = $this->postQuery($request->user())->whereHas('tagRecords', fn (Builder $query) => $query->whereKey($tagRecord->id))
            ->latest('published_at')->paginate(15)->withQueryString();
        $posts->getCollection()->each(fn (Post $post) => $post->load('tagRecords'));
        $this->setViewerReactions($posts);
        $tag = $tagRecord->name;
        return view('pages.tag', compact('tag', 'posts', 'tagRecord'));
    }

    public function page(string $slug): View
    {
        $page = SitePage::query()->published()->where('slug', $slug)->firstOrFail();
        // A page view is not a content modification.
        SitePage::withoutTimestamps(fn () => $page->incrementQuietly('views'));
        $page->refresh();
        return view('pages.show', compact('page', 'slug'));
    }

    public function contacts(Request $request): View
    {
        $email = (string) ($request->user()?->email ?? $request->old('email', ''));
        return view('pages.contacts', [
            'supportEmail' => config('mail.from.address'),
            'contactRequiresCode' => app(ContactEmailVerification::class)->requiresCode($request),
            'contactCodePending' => app(ContactEmailVerification::class)->hasPendingCode($request, $email),
            'contactEmailVerified' => app(ContactEmailVerification::class)->isVerified($request, $email),
        ]);
    }

    public function sendContactCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => [$request->user() ? 'nullable' : 'required', 'string', 'email', 'max:254'],
        ]);

        app(ContactEmailVerification::class)->send($request, $validated);

        return response()->json(['message' => 'Doğrulama kodu e-posta adresine gönderildi.']);
    }

    public function verifyContactCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => [$request->user() ? 'nullable' : 'required', 'string', 'email', 'max:254'],
            'verification_code' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
        ]);
        app(ContactEmailVerification::class)->verify($request, $validated);
        return response()->json(['verified' => true, 'message' => 'E-posta adresin doğrulandı.']);
    }

    public function sendContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [$request->user() ? 'nullable' : 'required', 'string', 'max:35'],
            'email' => [$request->user() ? 'nullable' : 'required', 'email', 'max:254'],
            'subject' => ['required', 'string', 'max:45'],
            'recipient' => ['required', 'in:support,editorial,marketing,partnerships,bug,suggestion'],
            'message' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'image', 'max:2048', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png'],
        ]);

        $protection = app(ContactSpamProtection::class);
        app(ContactEmailVerification::class)->consume($request, $validated, function () use ($protection, $request, $validated): void {
            $protection->validateSubmission($request, $validated);
        });
        $isSpam = $protection->isSuspicious($validated);

        $departments = [
            'support' => 'Teknik destek',
            'editorial' => 'Editör ekibi',
            'marketing' => 'Pazarlama',
            'partnerships' => 'İş birlikleri',
            'bug' => 'Hata bildirimi',
            'suggestion' => 'Görüş ve öneri',
        ];

        $attachmentPaths = [];
        foreach ($validated['attachments'] ?? [] as $attachment) {
            $attachmentPaths[] = $attachment->store('support-tickets', 'local');
        }

        $ticket = SupportTicket::create([
            'user_id' => $request->user()?->id,
            'name' => $request->user()?->displayName() ?? $validated['name'],
            'email' => $request->user()?->email ?? $validated['email'],
            'subject' => $validated['subject'],
            'department' => $validated['recipient'],
            'message' => trim($validated['message']),
            'attachments' => $attachmentPaths,
            'status' => $isSpam ? SupportTicket::STATUS_SPAM : SupportTicket::STATUS_NEW,
        ]);

        if ($isSpam) {
            return back()->with('status', 'Mesajın alındı.');
        }

        AdminNotificationService::sendToAdmins(
            'Yeni destek talebi',
            $ticket->name.' yeni bir destek talebi gönderdi: '.$ticket->subject,
            \App\Filament\Resources\SupportTickets\SupportTicketResource::getUrl(),
            $request->user() ? (int) $request->user()->id : null,
        );

        $supportEmail = config('mail.from.address');
        if (blank($supportEmail)) {
            return back()->with('status', 'Mesajın kaydedildi. Destek e-posta adresi yapılandırılmadığı için e-posta bildirimi gönderilemedi.');
        }

        $body = "Talep No: #{$ticket->id}\nGönderen: {$ticket->name}\nE-posta: {$ticket->email}\nBirim: {$departments[$ticket->department]}\n\n{$ticket->message}";
        try {
            Mail::raw($body, function ($mail) use ($supportEmail, $ticket, $departments, $validated): void {
                $mail->to($supportEmail)->replyTo($ticket->email, $ticket->name)
                    ->subject('[OgraFi Destek #' . $ticket->id . '] ' . $departments[$ticket->department] . ' - ' . $ticket->subject);
                foreach ($validated['attachments'] ?? [] as $attachment) {
                    $mail->attach($attachment->getRealPath(), [
                        'as' => $attachment->getClientOriginalName(),
                        'mime' => $attachment->getMimeType(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('status', 'Mesajın kaydedildi ancak e-posta bildirimi gönderilemedi. Destek ekibi talebini yönetim panelinden görebilir.');
        }

        return back()->with('status', 'Mesajın destek ekibine gönderildi.');
    }

    /** Akış kartlarının ortak sorgusu (seri ve paylaşılan klasör sayfaları da kullanır). */
    public function feedPostQuery(?User $viewer): Builder
    {
        return $this->postQuery($viewer);
    }

    public function primeViewerReactions($paginator): void
    {
        $this->setViewerReactions($paginator);
    }

    private function postQuery(?User $viewer): Builder
    {
        return Post::query()->published()->with(['user', 'channel', 'tagRecords'])
            ->with(['comments' => fn ($query) => $query->with('user')->limit(1)])
            ->withCount('comments')
            ->withCount([
                'reactions as likes_count' => fn (Builder $q) => $q->where('type', PostReaction::LIKE),
                'reactions as dislikes_count' => fn (Builder $q) => $q->where('type', PostReaction::DISLIKE),
            ])
            ->when($viewer, fn (Builder $q) => $q->whereNotIn('posts.user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('posts.user_id', $viewer->blockedByUsers()->select('users.id')))
            ->when($viewer, fn (Builder $q) => $q->with(['reactions' => fn ($r) => $r->where('user_id', $viewer->id)]))
            ->when($viewer, fn (Builder $q) => $q->withExists(['bookmarkedBy as is_bookmarked' => fn (Builder $r) => $r->where('user_id', $viewer->id)]));
    }

    private function setViewerReactions($paginator): void
    {
        $paginator->getCollection()->each(function (Post $post): void {
            if ($post->relationLoaded('reactions')) $post->setAttribute('viewer_reaction', $post->reactions->first()?->type);
        });
    }
}
