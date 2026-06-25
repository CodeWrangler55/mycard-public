<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EncounterRepository
{
    public function all(): array
    {
        $this->ensureDirectories();

        $encounters = [];

        foreach (File::files($this->contactsPath()) as $file) {
            if ($file->getExtension() !== 'json') {
                continue;
            }

            $decoded = json_decode(File::get($file->getPathname()), true);

            if (is_array($decoded)) {
                $encounters[] = $decoded;
            }
        }

        usort($encounters, function (array $left, array $right): int {
            return strcmp($right['updated_at'] ?? '', $left['updated_at'] ?? '');
        });

        return $encounters;
    }

    public function pendingReview(): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (array $encounter): bool => ! in_array($encounter['status'] ?? '', ['marked_sent', 'completed'], true)
                && (
                    ($encounter['card_image']['path'] ?? null)
                    || in_array($encounter['status'] ?? '', ['awaiting_details', 'ready', 'opened_in_messages', 'opened_in_email'], true)
                )
        ));
    }

    public function search(?string $query = null): array
    {
        $encounters = $this->all();

        if (! $query) {
            return $encounters;
        }

        $needle = Str::lower($query);

        return array_values(array_filter($encounters, function (array $encounter) use ($needle): bool {
            $haystack = implode(' ', array_filter([
                Arr::get($encounter, 'contact.first_name'),
                Arr::get($encounter, 'contact.last_name'),
                Arr::get($encounter, 'contact.company'),
                Arr::get($encounter, 'contact.title'),
                Arr::get($encounter, 'contact.phone'),
                Arr::get($encounter, 'contact.email'),
                Arr::get($encounter, 'capture.city'),
                Arr::get($encounter, 'capture.region'),
                Arr::get($encounter, 'capture.label'),
            ]));

            return Str::contains(Str::lower($haystack), $needle);
        }));
    }

    public function find(string $encounterId): ?array
    {
        $path = $this->encounterPath($encounterId);

        if (! File::exists($path)) {
            return null;
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function findByToken(string $token): ?array
    {
        foreach ($this->all() as $encounter) {
            if (($encounter['public_page']['token'] ?? null) === $token) {
                return $encounter;
            }
        }

        return null;
    }

    public function create(array $attributes): array
    {
        $encounterId = $attributes['encounter_id'] ?? (string) Str::uuid();
        $timestamp = now()->toIso8601String();

        $encounter = array_merge($this->blankEncounter($encounterId), $attributes, [
            'encounter_id' => $encounterId,
            'created_at' => $attributes['created_at'] ?? $timestamp,
            'updated_at' => $timestamp,
        ]);

        $this->save($encounter);

        return $encounter;
    }

    public function save(array $encounter): array
    {
        $this->ensureDirectories();

        $encounter['updated_at'] = now()->toIso8601String();

        $path = $this->encounterPath($encounter['encounter_id']);
        $temporary = $path.'.tmp';

        File::put($temporary, json_encode($encounter, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        File::move($temporary, $path);

        return $encounter;
    }

    public function storeCardImage(UploadedFile $file, string $encounterId): array
    {
        $this->ensureDirectories();

        $extension = $file->guessExtension() ?: $file->extension() ?: 'jpg';
        $mimeType = $file->getClientMimeType() ?: $file->getMimeType() ?: 'image/jpeg';
        $originalName = $file->getClientOriginalName();
        $filename = $encounterId.'.'.$extension;
        $path = $this->cardsPath().DIRECTORY_SEPARATOR.$filename;

        $file->move($this->cardsPath(), $filename);

        return [
            'filename' => $filename,
            'path' => $path,
            'mime_type' => $mimeType,
            'original_name' => $originalName,
        ];
    }

    public function markPublicPageOpened(string $token): ?array
    {
        $encounter = $this->findByToken($token);

        if (! $encounter) {
            return null;
        }

        $encounter['public_page']['opened_at'] = now()->toIso8601String();
        $encounter['public_page']['open_count'] = (int) ($encounter['public_page']['open_count'] ?? 0) + 1;

        return $this->save($encounter);
    }

    public function findExactMatch(?string $normalizedPhone, ?string $normalizedEmail, ?string $exceptEncounterId = null): ?array
    {
        foreach ($this->all() as $encounter) {
            if ($exceptEncounterId && $encounter['encounter_id'] === $exceptEncounterId) {
                continue;
            }

            $phoneMatches = $normalizedPhone
                && ($encounter['contact']['normalized_phone'] ?? null) === $normalizedPhone;
            $emailMatches = $normalizedEmail
                && ($encounter['contact']['normalized_email'] ?? null) === $normalizedEmail;

            if ($phoneMatches || $emailMatches) {
                return $encounter;
            }
        }

        return null;
    }

    public function previousEncountersFor(array $encounter): array
    {
        $phone = Arr::get($encounter, 'contact.normalized_phone');
        $email = Arr::get($encounter, 'contact.normalized_email');
        $encounterId = $encounter['encounter_id'];

        return array_values(array_filter($this->all(), function (array $candidate) use ($phone, $email, $encounterId): bool {
            if ($candidate['encounter_id'] === $encounterId) {
                return false;
            }

            return ($phone && ($candidate['contact']['normalized_phone'] ?? null) === $phone)
                || ($email && ($candidate['contact']['normalized_email'] ?? null) === $email);
        }));
    }

    public function blankEncounter(string $encounterId): array
    {
        return [
            'schema_version' => '1.0',
            'encounter_id' => $encounterId,
            'person_id' => null,
            'source' => 'card_first',
            'status' => 'awaiting_details',
            'created_at' => null,
            'updated_at' => null,
            'capture_timestamp_utc' => now()->toIso8601String(),
            'capture' => [
                'latitude' => null,
                'longitude' => null,
                'accuracy_meters' => null,
                'city' => null,
                'region' => null,
                'label' => null,
            ],
            'card_image' => [
                'filename' => null,
                'path' => null,
                'mime_type' => null,
                'original_name' => null,
            ],
            'qr_payload' => [
                'raw' => null,
                'parsed' => [],
            ],
            'contact' => [
                'first_name' => null,
                'last_name' => null,
                'company' => null,
                'title' => null,
                'phone' => null,
                'normalized_phone' => null,
                'email' => null,
                'normalized_email' => null,
                'website' => null,
                'linkedin' => null,
                'notes' => null,
            ],
            'message_history' => [],
            'public_page' => [
                'token' => null,
                'opened_at' => null,
                'open_count' => 0,
            ],
        ];
    }

    private function ensureDirectories(): void
    {
        File::ensureDirectoryExists($this->contactsPath());
        File::ensureDirectoryExists($this->cardsPath());
    }

    private function contactsPath(): string
    {
        return storage_path('app/private/scannedContacts');
    }

    private function cardsPath(): string
    {
        return storage_path('app/private/scannedcards');
    }

    private function encounterPath(string $encounterId): string
    {
        return $this->contactsPath().DIRECTORY_SEPARATOR.$encounterId.'.json';
    }
}
