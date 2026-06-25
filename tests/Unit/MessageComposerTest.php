<?php

namespace Tests\Unit;

use App\Support\MessageComposer;
use Tests\TestCase;

class MessageComposerTest extends TestCase
{
    public function test_public_url_uses_configured_base_url(): void
    {
        config()->set('mycard.base_url', 'https://example.com/mycard/');

        $url = app(MessageComposer::class)->publicUrl([
            'encounter_id' => 'encounter-123',
            'public_page' => [
                'token' => 'token-abc',
            ],
        ]);

        $this->assertSame('https://example.com/mycard/j/token-abc', $url);
    }
}
