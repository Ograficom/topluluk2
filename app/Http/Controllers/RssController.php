<?php

namespace App\Http\Controllers;

use App\Services\RssFeedService;
use Illuminate\Http\Response;

class RssController extends Controller
{
    public function all(RssFeedService $feeds): Response
    {
        return $this->response($feeds->xml('all'));
    }

    public function latest(RssFeedService $feeds): Response
    {
        return $this->response($feeds->xml('latest'));
    }

    public function author(RssFeedService $feeds, string $username): Response
    {
        return $this->response($feeds->xml('author', $username));
    }

    public function channel(RssFeedService $feeds, string $slug): Response
    {
        return $this->response($feeds->xml('channel', $slug));
    }

    public function tag(RssFeedService $feeds, string $slug): Response
    {
        return $this->response($feeds->xml('tag', $slug));
    }

    private function response(string $xml): Response
    {
        $response = response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(hash('sha256', $response->getContent()));
        $response->isNotModified(request());
        return $response;
    }
}
