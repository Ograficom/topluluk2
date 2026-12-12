<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagFollowController extends Controller
{
    /** Etiketi takip et / takibi bırak. Takip edilen etiketlerdeki yeni yazılar "Abonelikler" akışına ve bildirimlere gelir. */
    public function toggle(Request $request, string $tag): JsonResponse|RedirectResponse
    {
        $record = Tag::query()->where('slug', $tag)->firstOrFail();
        $followed = $request->user()->followedTags();

        if ($followed->whereKey($record->id)->exists()) {
            $followed->detach($record->id);
            $following = false;
            $message = '#'.$record->name.' takibi bırakıldı.';
        } else {
            abort_if($request->user()->followedTags()->count() >= 200, 422, 'En fazla 200 etiket takip edebilirsin.');
            $followed->syncWithoutDetaching([$record->id]);
            $following = true;
            $message = '#'.$record->name.' takip ediliyor. Bu etiketteki yeni yazılar Abonelikler akışına gelecek.';
        }

        if ($request->expectsJson()) {
            return response()->json(['tag_following' => $following, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
