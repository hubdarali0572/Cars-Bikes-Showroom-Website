<?php

namespace App\Support\Translation;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class DatabaseContentTranslator
{
    private const ENDPOINT = 'https://api.mymemory.translated.net/get';

    private const MAX_CHUNK_BYTES = 450;

    /**
     * Translate string values without changing the source database attributes.
     */
    public function translate(mixed $value, ?string $key = null, bool $isRoot = true, string $locale = 'en'): mixed
    {
        if (is_array($value)) {
            foreach ($value as $itemKey => $item) {
                $value[$itemKey] = $this->translate(
                    $item,
                    is_string($itemKey) ? $itemKey : null,
                    false,
                    $locale
                );
            }

            return $value;
        }

        if (! is_string($value) || (! $isRoot && $this->isNonTranslatableKey($key))) {
            return $value;
        }

        return $this->translateString($value, $locale);
    }

    public function translateForLocale(mixed $value, string $locale): mixed
    {
        return $locale === 'en' ? $value : $this->translate($value, null, true, $locale);
    }

    private function translateString(string $text, string $locale): string
    {
        $parts = preg_split(
            '/(<[^>]*>|https?:\/\/[^\s<]+|mailto:[^\s<]+|[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}|&(?:#\d+|#x[\da-fA-F]+|[A-Za-z]+);)/u',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($parts === false) {
            throw new UnexpectedValueException('Unable to split translatable content safely.');
        }

        foreach ($parts as $index => $part) {
            if ($this->isProtectedContent($part)) {
                continue;
            }

            $parts[$index] = $this->translateSegment($part, $locale);
        }

        return implode('', $parts);
    }

    private function translateSegment(string $text, string $locale): string
    {
        if (! preg_match('/\p{L}/u', $text) || preg_match('/^\p{Lu}[\p{Lu}\d\s&+.-]*$/u', $text)) {
            return $text;
        }

        $cacheKey = 'localized-text:en:'.$locale.':'.hash('sha256', $text);

        if (Cache::has($cacheKey)) {
            return (string) Cache::get($cacheKey);
        }

        try {
            $translated = '';

            foreach ($this->splitIntoChunks($text) as [$chunk, $separator]) {
                $translated .= $this->translateChunk($chunk, $locale).$separator;
            }

            $translated = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            Cache::put($cacheKey, $translated, now()->addYear());

            return $translated;
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            Log::warning('Automatic database-content translation failed; showing English source.', [
                'source_hash' => hash('sha256', $text),
                'locale' => $locale,
                'error_type' => $exception::class,
            ]);

            Cache::put($cacheKey, $text, now()->addMinutes(10));

            return $text;
        }
    }

    /**
     * @return list<array{string, string}>
     */
    private function splitIntoChunks(string $text): array
    {
        $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($tokens === false) {
            throw new UnexpectedValueException('Unable to split translatable text into chunks.');
        }

        $chunks = [];
        $chunk = '';
        $separator = '';

        foreach ($tokens as $token) {
            if (preg_match('/^\s+$/u', $token)) {
                $separator .= $token;

                continue;
            }

            if (strlen($token) > self::MAX_CHUNK_BYTES) {
                if ($chunk !== '') {
                    $chunks[] = [$chunk, $separator];
                    $chunk = '';
                    $separator = '';
                } elseif ($separator !== '' && $chunks !== []) {
                    $lastChunk = array_key_last($chunks);
                    $chunks[$lastChunk][1] .= $separator;
                    $separator = '';
                } elseif ($separator !== '') {
                    $chunk = $separator;
                    $separator = '';
                }

                while (strlen($token) > self::MAX_CHUNK_BYTES - strlen($chunk)) {
                    $availableBytes = self::MAX_CHUNK_BYTES - strlen($chunk);
                    $part = mb_strcut($token, 0, $availableBytes, 'UTF-8');

                    if ($part === '') {
                        throw new UnexpectedValueException('Unable to split an oversized translation token.');
                    }

                    $chunks[] = [$chunk.$part, ''];
                    $chunk = '';
                    $token = substr($token, strlen($part));
                }

                $chunk .= $token;

                continue;
            }

            if (strlen($chunk.$separator.$token) > self::MAX_CHUNK_BYTES && $chunk !== '') {
                $chunks[] = [$chunk, $separator];
                $chunk = $token;
                $separator = '';
            } else {
                $chunk .= $separator.$token;
                $separator = '';
            }
        }

        if ($chunk !== '') {
            $chunks[] = [$chunk, $separator];
        } elseif ($separator !== '' && $chunks !== []) {
            $lastChunk = array_key_last($chunks);
            $chunks[$lastChunk][1] .= $separator;
        }

        return $chunks;
    }

    private function translateChunk(string $text, string $locale): string
    {
        $parameters = [
            'q' => $text,
            'langpair' => 'en|'.$locale,
        ];
        $contactEmail = config('services.mymemory.contact_email');

        if (is_string($contactEmail) && filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $parameters['de'] = $contactEmail;
        }

        $response = Http::acceptJson()
            ->timeout(8)
            ->get(self::ENDPOINT, $parameters)
            ->throw();

        $body = $response->json();
        $translated = data_get($body, 'responseData.translatedText');

        if (
            ! is_array($body)
            || (int) data_get($body, 'responseStatus') !== 200
            || ! is_string($translated)
            || trim($translated) === ''
        ) {
            throw new UnexpectedValueException('The translation provider returned an invalid response.');
        }

        return $translated;
    }

    private function isProtectedContent(string $text): bool
    {
        return preg_match('/^(?:<[^>]*>|https?:\/\/[^\s<]+|mailto:[^\s<]+|[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}|&(?:#\d+|#x[\da-fA-F]+|[A-Za-z]+);)$/u', $text) === 1;
    }

    private function isNonTranslatableKey(?string $key): bool
    {
        return $key !== null && in_array(strtolower($key), [
            'author',
            'code',
            'email',
            'href',
            'icon',
            'id',
            'image',
            'logo',
            'name',
            'path',
            'person_name',
            'phone',
            'slug',
            'src',
            'thumbnail',
            'url',
            'website',
        ], true);
    }
}
