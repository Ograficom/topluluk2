<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

final class AnimatedAvatar
{
    public static function store(UploadedFile $file, bool $pro): string
    {
        $mime = $file->getMimeType();
        if (in_array($mime, ['image/jpeg', 'image/png'], true)) {
            // Reject animated PNG so the Pro-only restriction cannot be bypassed.
            if ($mime === 'image/png' && self::animatedPng($file)) {
                self::fail('Hareketli profil için GIF veya MP4 kullanın.');
            }
            if ($file->getSize() > 2048 * 1024) self::fail('Fotoğraf en fazla 2 MB olabilir.');
            $path = $file->store('avatars', 'public');
            if (!$path) self::fail('Profil fotoğrafı kaydedilemedi.');
            return $path;
        }
        if (!$pro) self::fail('Hareketli profil fotoğrafı PRO üyelerine özeldir.');
        if (!in_array($mime, ['image/gif', 'video/mp4', 'video/quicktime', 'video/webm'], true)) {
            self::fail('GIF, MP4, MOV veya WebM dosyası seçin.');
        }
        $input = $file->getRealPath();
        $output = tempnam(sys_get_temp_dir(), 'ografi-avatar-');
        if ($output === false) self::fail('Geçici dosya oluşturulamadı.');
        try {
            // Probe only the first video stream; all uploaded motion becomes an image.
            $probe = new Process(['ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries',
                'stream=width,height,duration:format=duration', '-of', 'json', '-protocol_whitelist', 'file', $input]);
            $probe->setTimeout(10);
            $probe->mustRun();
            $data = json_decode($probe->getOutput(), true, 32, JSON_THROW_ON_ERROR);
            $stream = $data['streams'][0] ?? [];
            $duration = $stream['duration'] ?? $data['format']['duration'] ?? null;
            if (!is_numeric($duration) || !is_finite((float) $duration) || (float) $duration <= 0 || (float) $duration > 5) {
                self::fail('GIF veya video en fazla 5 saniye olabilir.');
            }
            $w = (int) ($stream['width'] ?? 0);
            $h = (int) ($stream['height'] ?? 0);
            if ($w < 1 || $h < 1 || $w > 1920 || $h > 1920) self::fail('Hareketli profil çözünürlüğü en fazla 1920 × 1920 olabilir.');
            $process = new Process(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-threads', '1',
                '-protocol_whitelist', 'file', '-i', $input, '-an', '-sn', '-dn', '-t', '5',
                '-filter_complex_threads', '1', '-filter_complex',
                '[0:v:0]fps=12,scale=256:256:force_original_aspect_ratio=increase,crop=256:256,setsar=1,split[a][b];[a]palettegen=max_colors=128[p];[b][p]paletteuse',
                '-loop', '0', '-f', 'gif', $output]);
            $process->setTimeout(20);
            $process->mustRun();
            if (!filesize($output) || filesize($output) > 3 * 1024 * 1024) self::fail('Hareketli profil dosyası çok büyük.');
            $path = 'avatars/'.\Illuminate\Support\Str::uuid().'.gif';
            $handle = fopen($output, 'rb');
            if (!$handle) self::fail('Profil fotoğrafı okunamadı.');
            try {
                if (!Storage::disk('public')->put($path, $handle)) self::fail('Profil fotoğrafı kaydedilemedi.');
            } finally {
                fclose($handle);
            }
            return $path;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            self::fail('GIF veya video işlenemedi. Başka bir dosya deneyin.');
        } finally {
            @unlink($output);
        }
    }

    private static function animatedPng(UploadedFile $file): bool
    {
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) self::fail('Fotoğraf okunamadı.');
        $offset = 8;
        $size = strlen($bytes);
        while ($offset + 12 <= $size) {
            $length = unpack('N', substr($bytes, $offset, 4))[1];
            $type = substr($bytes, $offset + 4, 4);
            if ($type === 'acTL') return true;
            if ($type === 'IEND') break;
            if ($length > $size - $offset - 12) break;
            $offset += 12 + $length;
        }
        return false;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['avatar' => $message]);
    }
}
