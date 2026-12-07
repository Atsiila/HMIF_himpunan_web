<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR absensi kegiatan. Payload ditandatangani dengan secret periode kegiatan
 * supaya QR dari kegiatan lain tidak bisa dipakai.
 */
class QrCodeService
{
    public function payload(int $eventId, string $registrationCode, string $secret): string
    {
        return $eventId . '|' . $registrationCode . '|' . substr(hash_hmac('sha256', $eventId . $registrationCode, $secret), 0, 16);
    }

    public function verify(string $payload, string $secret): ?array
    {
        [$eventId, $code, $signature] = array_pad(explode('|', trim($payload), 3), 3, null);

        if (! $eventId || ! $code || ! $signature) {
            return null;
        }

        $expected = substr(hash_hmac('sha256', $eventId . $code, $secret), 0, 16);

        return hash_equals($expected, $signature) ? ['event_id' => (int) $eventId, 'code' => $code] : null;
    }

    /** SVG siap di-embed di halaman cetak / poster. */
    public function svg(string $text, int $size = 320): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 8), new SvgImageBackEnd()));

        return $writer->writeString($text, 'UTF-8', ErrorCorrectionLevel::Q());
    }

    public function dataUri(string $text, int $size = 320): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($text, $size));
    }
}
