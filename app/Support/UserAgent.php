<?php

namespace App\Support;

class UserAgent
{
    /**
     * Parse a user agent string into a browser, platform and device label.
     *
     * @return array{browser: string, platform: string, device: string}
     */
    public static function parse(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return [
                'browser' => 'Unknown',
                'platform' => 'Unknown',
                'device' => 'Unknown',
            ];
        }

        $device = self::device($ua);

        if ($device === 'Bot') {
            return [
                'browser' => 'Bot',
                'platform' => self::platform($ua),
                'device' => 'Bot',
            ];
        }

        [$browser, $version] = self::browser($ua);

        return [
            'browser' => $version !== '' ? "{$browser} {$version}" : $browser,
            'platform' => self::platform($ua),
            'device' => $device,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function browser(string $ua): array
    {
        $patterns = [
            'Edge' => '/Edg(?:e|A|iOS)?\/([\d.]+)/i',
            'Opera' => '/OPR\/([\d.]+)/i',
            'Samsung Internet' => '/SamsungBrowser\/([\d.]+)/i',
            'Chrome' => '/(?:Chrome|CriOS)\/([\d.]+)/i',
            'Firefox' => '/(?:Firefox|FxiOS)\/([\d.]+)/i',
            'Safari' => '/Version\/([\d.]+).*Safari/i',
            'Internet Explorer' => '/(?:MSIE\s|rv:)([\d.]+).*Trident/i',
        ];

        foreach ($patterns as $browser => $pattern) {
            if (preg_match($pattern, $ua, $matches) === 1) {
                return [$browser, $matches[1] ?? ''];
            }
        }

        if (preg_match('/Safari\//i', $ua) === 1) {
            return ['Safari', ''];
        }

        if (preg_match('/curl\/([\d.]+)/i', $ua, $matches) === 1) {
            return ['curl', $matches[1] ?? ''];
        }

        if (preg_match('/wget\/([\d.]+)/i', $ua, $matches) === 1) {
            return ['Wget', $matches[1] ?? ''];
        }

        if (preg_match('/python-requests\/([\d.]+)/i', $ua, $matches) === 1) {
            return ['Python Requests', $matches[1] ?? ''];
        }

        if (preg_match('/postmanruntime\/([\d.]+)/i', $ua, $matches) === 1) {
            return ['Postman', $matches[1] ?? ''];
        }

        return ['Unknown', ''];
    }

    private static function platform(string $ua): string
    {
        $patterns = [
            'Windows' => '/Windows NT|Win64|WOW64/i',
            'Android' => '/Android/i',
            'iOS' => '/iPhone|iPad|iPod/i',
            'macOS' => '/Macintosh|Mac OS X/i',
            'ChromeOS' => '/CrOS/i',
            'Linux' => '/Linux/i',
        ];

        foreach ($patterns as $platform => $pattern) {
            if (preg_match($pattern, $ua) === 1) {
                return $platform;
            }
        }

        return 'Unknown';
    }

    private static function device(string $ua): string
    {
        if (preg_match('/bot|crawler|spider|slurp|bingpreview|facebookexternalhit|headlesschrome|lighthouse|pingdom|uptimerobot|curl\/|wget\/|python-requests|postmanruntime/i', $ua) === 1) {
            return 'Bot';
        }

        if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) === 1) {
            return 'Tablet';
        }

        if (preg_match('/Mobile|Mobi|iPhone|iPod|Android/i', $ua) === 1) {
            return 'Mobile';
        }

        return 'Desktop';
    }
}
