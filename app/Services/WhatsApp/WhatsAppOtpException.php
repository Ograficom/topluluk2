<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/** Kullanıcıya olduğu gibi gösterilebilecek OTP hatası (sınır, süre, yanlış kod, gönderim). */
class WhatsAppOtpException extends RuntimeException
{
}
