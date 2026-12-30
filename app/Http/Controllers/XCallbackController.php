<?php

namespace App\Http\Controllers;

use App\Services\XAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** X'in izin ekranından dönüş; yalnız sunucuda social:connect-x ile başlatılan istek kabul edilir. */
class XCallbackController extends Controller
{
    public function __invoke(Request $request, XAccount $account): Response
    {
        $state = is_string($request->query('state')) ? $request->query('state') : '';
        abort_unless($account->validState($state), 404);
        $code = $request->query('code');
        if (! is_string($code) || $code === '') return $this->text('X hesabı bağlanmadı: izin verilmedi.', 422);

        try {
            $account->connect($state, $code);
        } catch (\RuntimeException $exception) {
            return $this->text('X hesabı bağlanmadı. '.$exception->getMessage(), 422);
        }

        return $this->text('X hesabı bağlandı. Bu sayfayı kapatabilirsin.');
    }

    private function text(string $message, int $status = 200): Response
    {
        return response($message, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
