<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PostStatsRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class PostReadController extends Controller
{
    /**
     * Yazının sonuna kadar okunduğunu kaydeder (okuma oranı için). Okur yazının büyük kısmını
     * kaydırıp yeterince kaldığında ozellikler.js bir kez gönderir; aynı okur için günde bir kez sayılır.
     */
    public function store(Request $request, Post $post, PostStatsRecorder $stats): Response
    {
        if (! $post->isLive() || ($request->user() && (int) $request->user()->id === (int) $post->user_id)) {
            return response()->noContent();
        }

        $reader = $request->user()?->id ? 'u'.$request->user()->id : 's'.sha1($request->session()->getId().'|'.$request->ip());
        if (Cache::add('post-read:'.$post->id.':'.$reader.':'.now()->toDateString(), 1, now()->endOfDay())) {
            $stats->recordRead($post);
        }

        return response()->noContent();
    }
}
