<?php

namespace App\Http\Controllers;

use App\Services\RssFeedService;
use Illuminate\Http\Response;

class RssReaderController extends Controller
{
    public function index(RssFeedService $feeds): Response
    {
        $response = response($feeds->xml('all'), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(hash('sha256', $response->getContent()));
        $response->isNotModified(request());
        return $response;
    }
}
