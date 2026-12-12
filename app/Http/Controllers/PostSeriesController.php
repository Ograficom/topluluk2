<?php

namespace App\Http\Controllers;

use App\Models\PostSeries;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostSeriesController extends Controller
{
    /** Serinin herkese açık sayfası: yayındaki bölümler sırayla. */
    public function show(Request $request, PostSeries $series, CommunityController $community): View
    {
        $posts = $community->feedPostQuery($request->user())
            ->where('posts.series_id', $series->id)
            ->where('posts.user_id', $series->user_id)
            ->reorder()->orderBy('series_position')->orderBy('published_at')->orderBy('posts.id')
            ->paginate(20)->withQueryString();
        abort_if($posts->isEmpty() && ! $request->user()?->is($series->user), 404);
        $community->primeViewerReactions($posts);
        $series->load('user');

        return view('posts.series', compact('series', 'posts'));
    }
}
