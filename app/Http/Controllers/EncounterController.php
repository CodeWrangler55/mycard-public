<?php

namespace App\Http\Controllers;

use App\Support\EncounterRepository;
use App\Support\MessageComposer;
use App\Support\QrPayloadParser;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class EncounterController extends Controller
{
    public function storeCard(Request $request, EncounterRepository $repository, QrPayloadParser $parser)
    {
        $data = $request->validate([
            'encounter_id' => ['nullable', 'string'],
            'card_image' => ['required', 'image', 'max:8192'],
            'qr_payload' => ['nullable', 'string'],
            'label' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'accuracy_meters' => ['nullable', 'numeric'],
        ]);

        $encounter = ($data['encounter_id'] ?? null)
            ? $repository->find($data['encounter_id'])
            : null;

        $encounter ??= $repository->create([
            'source' => ($data['encounter_id'] ?? null) ? 'my_qr_first' : 'card_first',
            'status' => 'awaiting_details',
        ]);

        $cardImage = $repository->storeCardImage($request->file('card_image'), $encounter['encounter_id']);
        $parsedQr = $parser->parse($data['qr_payload'] ?? null);

        $encounter['card_image'] = $cardImage;
        $encounter['qr_payload'] = [
            'raw' => $data['qr_payload'] ?? null,
            'parsed' => $parsedQr,
        ];
        $encounter['capture'] = array_merge($encounter['capture'] ?? [], [
            'label' => $data['label'] ?? Arr::get($encounter, 'capture.label'),
            'city' => $data['city'] ?? Arr::get($encounter, 'capture.city'),
            'region' => $data['region'] ?? Arr::get($encounter, 'capture.region'),
            'latitude' => $data['latitude'] ?? Arr::get($encounter, 'capture.latitude'),
            'longitude' => $data['longitude'] ?? Arr::get($encounter, 'capture.longitude'),
            'accuracy_meters' => $data['accuracy_meters'] ?? Arr::get($encounter, 'capture.accuracy_meters'),
        ]);
        $encounter['contact'] = $this->mergeContact($encounter['contact'] ?? [], $parsedQr);
        $this->applyMatchState($encounter, $repository);

        $repository->save($encounter);

        return redirect()->route('review.show', $encounter['encounter_id']);
    }

    public function storeManual(Request $request, EncounterRepository $repository)
    {
        $data = $request->validate([
            'encounter_id' => ['nullable', 'string'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'url', 'max:255'],
            'linkedin' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'label' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'accuracy_meters' => ['nullable', 'numeric'],
        ]);

        $encounter = ($data['encounter_id'] ?? null)
            ? $repository->find($data['encounter_id'])
            : null;

        $encounter ??= $repository->create([
            'source' => ($data['encounter_id'] ?? null) ? 'my_qr_first' : 'card_first',
            'status' => 'awaiting_details',
        ]);

        $encounter['capture'] = array_merge($encounter['capture'] ?? [], [
            'label' => $data['label'] ?? Arr::get($encounter, 'capture.label'),
            'city' => $data['city'] ?? Arr::get($encounter, 'capture.city'),
            'region' => $data['region'] ?? Arr::get($encounter, 'capture.region'),
            'latitude' => $data['latitude'] ?? Arr::get($encounter, 'capture.latitude'),
            'longitude' => $data['longitude'] ?? Arr::get($encounter, 'capture.longitude'),
            'accuracy_meters' => $data['accuracy_meters'] ?? Arr::get($encounter, 'capture.accuracy_meters'),
        ]);
        $encounter['contact'] = $this->mergeContact($encounter['contact'] ?? [], $data);
        $this->applyMatchState($encounter, $repository);

        $repository->save($encounter);

        return redirect()->route('review.show', $encounter['encounter_id']);
    }

    public function handoff(string $encounterId, string $channel, EncounterRepository $repository, MessageComposer $composer)
    {
        $encounter = $repository->find($encounterId);

        abort_unless($encounter, 404);
        abort_unless(in_array($channel, ['sms', 'email'], true), 404);

        $publicUrl = $composer->publicUrl($encounter);
        $body = $channel === 'sms'
            ? $composer->composeText($encounter)
            : $composer->composeEmailBody($encounter);

        $subject = $channel === 'email'
            ? $composer->composeEmailSubject($encounter)
            : null;

        $encounter['message_history'][] = [
            'follow_up_id' => (string) Str::uuid(),
            'channel' => $channel,
            'destination' => $channel === 'sms'
                ? ($encounter['contact']['phone'] ?? null)
                : ($encounter['contact']['email'] ?? null),
            'subject' => $subject,
            'body' => $body,
            'public_url' => $publicUrl,
            'draft_created_at' => now()->toIso8601String(),
            'handoff_at' => now()->toIso8601String(),
            'confirmed_sent_at' => null,
        ];
        $encounter['status'] = $channel === 'sms' ? 'opened_in_messages' : 'opened_in_email';

        $repository->save($encounter);

        if ($channel === 'sms') {
            return redirect()->away($composer->smsHref($encounter, $body));
        }

        return redirect()->away($composer->mailtoHref($encounter, $subject ?? '', $body));
    }

    public function markSent(string $encounterId, EncounterRepository $repository)
    {
        $encounter = $repository->find($encounterId);

        abort_unless($encounter, 404);

        $history = $encounter['message_history'] ?? [];
        $lastIndex = array_key_last($history);

        if ($lastIndex !== null && empty($history[$lastIndex]['confirmed_sent_at'])) {
            $history[$lastIndex]['confirmed_sent_at'] = now()->toIso8601String();
            $encounter['message_history'] = $history;
        }

        $encounter['status'] = 'marked_sent';
        $repository->save($encounter);

        return redirect()->route('review.show', $encounterId)->with('status', 'Follow-up marked as sent.');
    }

    private function mergeContact(array $contact, array $incoming): array
    {
        $contact = array_merge($contact, array_filter([
            'first_name' => $incoming['first_name'] ?? null,
            'last_name' => $incoming['last_name'] ?? null,
            'company' => $incoming['company'] ?? null,
            'title' => $incoming['title'] ?? null,
            'phone' => $incoming['phone'] ?? null,
            'email' => $incoming['email'] ?? null,
            'website' => $incoming['website'] ?? null,
            'linkedin' => $incoming['linkedin'] ?? null,
            'notes' => $incoming['notes'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== ''));

        $contact['normalized_phone'] = $this->normalizePhone($contact['phone'] ?? null);
        $contact['normalized_email'] = $this->normalizeEmail($contact['email'] ?? null);

        return $contact;
    }

    private function applyMatchState(array &$encounter, EncounterRepository $repository): void
    {
        $match = $repository->findExactMatch(
            $encounter['contact']['normalized_phone'] ?? null,
            $encounter['contact']['normalized_email'] ?? null,
            $encounter['encounter_id']
        );

        if ($match) {
            $encounter['person_id'] = $match['person_id'] ?? $match['encounter_id'];
        }

        $hasDestination = ! empty($encounter['contact']['phone']) || ! empty($encounter['contact']['email']);
        $encounter['status'] = $hasDestination ? 'ready' : 'awaiting_details';
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        return $digits !== '' ? $digits : null;
    }

    private function normalizeEmail(?string $email): ?string
    {
        return $email ? Str::lower(trim($email)) : null;
    }
}
