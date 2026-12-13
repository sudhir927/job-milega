<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;
use Config\Services;

/**
 * Provides localized and bilingual (English + Hindi) messages for API responses and validation.
 */
class Bilingual
{
    public static function detectMode(?IncomingRequest $request = null): string
    {
        $req = $request ?? Services::request();
        if (! $req instanceof IncomingRequest) {
            return 'both';
        }

        $queryLang = strtolower(trim((string) $req->getGet('lang')));
        if (in_array($queryLang, ['en', 'hi', 'both'], true)) {
            return $queryLang;
        }

        $header = strtolower(trim($req->getHeaderLine('Accept-Language')));
        if ($header !== '') {
            if (str_starts_with($header, 'hi')) {
                return 'hi';
            }
            if (str_starts_with($header, 'en')) {
                return 'en';
            }
        }

        return 'both';
    }

    public static function msg(string $key, array $args = [], ?string $mode = null): string
    {
        $resolvedMode = $mode ?? self::detectMode();
        $en           = (string) lang('JobSathi.' . $key, $args, 'en');
        $hi           = (string) lang('JobSathi.' . $key, $args, 'hi');

        return match ($resolvedMode) {
            'hi'    => $hi,
            'en'    => $en,
            default => "{$en} | {$hi}",
        };
    }

    /**
     * Build a bilingual [en => ..., hi => ...] pair for structured error payloads.
     *
     * @return array{en: string, hi: string}
     */
    public static function pair(string $key, array $args = []): array
    {
        return [
            'en' => (string) lang('JobSathi.' . $key, $args, 'en'),
            'hi' => (string) lang('JobSathi.' . $key, $args, 'hi'),
        ];
    }
}
