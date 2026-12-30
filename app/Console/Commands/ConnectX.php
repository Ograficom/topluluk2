<?php

namespace App\Console\Commands;

use App\Services\XAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ConnectX extends Command
{
    protected $signature = 'social:connect-x';

    protected $description = 'Yazıların paylaşılacağı X hesabını bağlamak için izin adresi üretir';

    public function handle(XAccount $account): int
    {
        if (! Schema::hasTable('social_tokens')) {
            $this->error('Önce php artisan migrate çalıştırılmalı.');

            return self::FAILURE;
        }
        if (! $account->configured()) {
            $this->error('.env dosyasında X_CLIENT_ID ve X_CLIENT_SECRET boş.');

            return self::FAILURE;
        }
        $this->line('X uygulamasında kayıtlı olması gereken dönüş adresi: '.$account->callbackUrl());
        $this->newLine();
        $this->line('Paylaşım yapılacak X hesabı açıkken 15 dakika içinde bu adresi tarayıcıda aç:');
        $this->line($account->authorizeUrl());

        return self::SUCCESS;
    }
}
