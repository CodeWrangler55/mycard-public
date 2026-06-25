<?php

namespace App\Support;

use Illuminate\Support\Str;

class QrPayloadParser
{
    public function parse(?string $payload): array
    {
        $payload = trim((string) $payload);

        if ($payload === '') {
            return [];
        }

        if (Str::startsWith(Str::upper($payload), 'BEGIN:VCARD')) {
            return $this->parseVCard($payload);
        }

        if (Str::startsWith(Str::lower($payload), 'mailto:')) {
            return ['email' => Str::after($payload, 'mailto:')];
        }

        if (Str::startsWith(Str::lower($payload), 'tel:')) {
            return ['phone' => Str::after($payload, 'tel:')];
        }

        if (filter_var($payload, FILTER_VALIDATE_URL)) {
            return ['website' => $payload];
        }

        return ['notes' => $payload];
    }

    private function parseVCard(string $payload): array
    {
        $parsed = [];
        $lines = preg_split('/\r\n|\r|\n/', $payload) ?: [];

        foreach ($lines as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = explode(':', $line, 2);
            $key = Str::upper($key);
            $value = trim($value);

            if ($value === '') {
                continue;
            }

            if (Str::startsWith($key, 'FN')) {
                $parts = preg_split('/\s+/', $value, 2) ?: [$value];
                $parsed['first_name'] = $parts[0] ?? null;
                $parsed['last_name'] = $parts[1] ?? null;
            } elseif (Str::startsWith($key, 'N')) {
                $parts = explode(';', $value);
                $parsed['last_name'] ??= $parts[0] ?? null;
                $parsed['first_name'] ??= $parts[1] ?? null;
            } elseif (Str::startsWith($key, 'ORG')) {
                $parsed['company'] = $value;
            } elseif (Str::startsWith($key, 'TITLE')) {
                $parsed['title'] = $value;
            } elseif (Str::startsWith($key, 'TEL')) {
                $parsed['phone'] ??= $value;
            } elseif (Str::startsWith($key, 'EMAIL')) {
                $parsed['email'] ??= $value;
            } elseif (Str::startsWith($key, 'URL')) {
                $parsed['website'] ??= $value;
            } elseif (Str::contains($key, 'LINKEDIN')) {
                $parsed['linkedin'] = $value;
            }
        }

        return array_filter($parsed, fn ($value): bool => $value !== null && $value !== '');
    }
}
