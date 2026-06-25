<?php

namespace App\Support;

class MessageComposer
{
    public function composeText(array $encounter): string
    {
        $firstName = $encounter['contact']['first_name'] ?: 'there';
        $ownerName = config('mycard.owner.name');
        $location = $this->locationPhrase($encounter);
        $url = $this->publicUrl($encounter);

        return trim("Hi {$firstName}, this is {$ownerName}. Great meeting you{$location}. Here's my contact page: {$url}");
    }

    public function composeEmailSubject(array $encounter): string
    {
        $firstName = $encounter['contact']['first_name'] ?: 'there';

        return "Great meeting you, {$firstName}";
    }

    public function composeEmailBody(array $encounter): string
    {
        $ownerName = config('mycard.owner.name');
        $location = $this->locationPhrase($encounter);
        $url = $this->publicUrl($encounter);

        return trim("Hi,\n\nThis is {$ownerName}. Great meeting you{$location}.\n\nHere is my contact page:\n{$url}\n");
    }

    public function smsHref(array $encounter, string $body): string
    {
        $phone = $encounter['contact']['normalized_phone']
            ?? preg_replace('/\D+/', '', (string) ($encounter['contact']['phone'] ?? ''));

        return 'sms:'.$phone.'&body='.rawurlencode($body);
    }

    public function mailtoHref(array $encounter, string $subject, string $body): string
    {
        $email = $encounter['contact']['email'] ?? '';

        return 'mailto:'.$email.'?subject='.rawurlencode($subject).'&body='.rawurlencode($body);
    }

    public function publicUrl(array $encounter): string
    {
        $token = $encounter['public_page']['token'] ?? $encounter['encounter_id'];

        return rtrim(config('mycard.base_url'), '/').'/j/'.$token;
    }

    private function locationPhrase(array $encounter): string
    {
        $label = $encounter['capture']['label'] ?? null;
        $city = $encounter['capture']['city'] ?? null;

        if ($label) {
            return ' at '.$label;
        }

        if ($city) {
            return ' in '.$city;
        }

        return '';
    }
}
