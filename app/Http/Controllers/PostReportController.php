<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostReport;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PostReportController extends Controller
{
    public function hide(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->is_published && !$post->is_spam && (!$post->published_at || $post->published_at->isPast()), 404);
        $scope = $request->validate(['scope' => ['required', 'in:post,author,channel']])['scope'];
        $user = $request->user();
        if ($scope === 'author') {
            abort_if($user->id === $post->user_id, 422);
            $user->blockedUsers()->syncWithoutDetaching([$post->user_id]);
        } elseif ($scope === 'channel') {
            abort_unless($post->channel_id, 422);
            $user->forceFill(['muted_channels' => array_values(array_unique(array_merge((array) $user->muted_channels, [$post->channel_id])))])->save();
        } else {
            $preferences = $user->notification_preferences ?? [];
            $preferences['hidden_posts'] = array_values(array_unique(array_merge((array) ($preferences['hidden_posts'] ?? []), [$post->id])));
            $user->forceFill(['notification_preferences' => $preferences])->save();
        }
        return back()->with('status', 'Gizleme tercihin kaydedildi.');
    }

    public function store(Request $request, Post $post): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless($post->is_published && (! $post->published_at || $post->published_at->isPast()), 404);

        $validated = $request->validate([
            'reason' => ['required', 'in:spam,misinformation,harassment,copyright,inappropriate,other'],
            'details' => ['nullable', 'string', 'max:2000'],
        ], [
            'reason.required' => 'Lütfen bildirim nedenini seçin.',
        ]);

        $report = PostReport::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        // The report is already stored and visible in the administration panel.
        // Failure to deliver an auxiliary notification must not fail submission.
        try {
            AdminNotificationService::sendToAdmins(
                'Yeni yazı şikayeti',
                $request->user()->displayName().' bir yazıyı şikayet etti: '.$post->title,
                \App\Filament\Resources\PostReports\PostReportResource::getUrl(panel: 'admin'),
                (int) $request->user()->id,
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        $recipient = config('mail.from.address');
        if (filled($recipient)) {
            try {
                Mail::raw(
                    "Yeni yazı bildirimi\n\nYazı: {$post->title}\nBağlantı: ".route('posts.show', $post)
                    ."\nBildiren: ".$request->user()->displayName()
                    ."\nNeden: {$report->reason}\nAçıklama: ".($report->details ?: 'Belirtilmedi')
                    ."\nBildirim No: {$report->id}",
                    fn ($message) => $message->to($recipient)->subject('[OgraFi] Yeni yazı bildirimi')
                );
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $message = 'Bildirimin alındı. İnceleme için yönetime iletildi.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 201);
        }

        return back()->with('status', $message);
    }
}
