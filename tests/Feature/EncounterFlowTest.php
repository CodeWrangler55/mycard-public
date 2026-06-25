<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EncounterFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/private'));
        $this->withSession(['mycard.authenticated' => true]);
    }

    public function test_card_capture_creates_a_reviewable_encounter(): void
    {
        $file = UploadedFile::fake()->image('card.jpg');

        $this->post('/encounters/card', [
            'card_image' => $file,
            'city' => 'Orlando',
            'qr_payload' => 'BEGIN:VCARD'.PHP_EOL.'FN:Jane Doe'.PHP_EOL.'TEL:+1 407 555 1212'.PHP_EOL.'EMAIL:jane@example.com'.PHP_EOL.'END:VCARD',
        ])->assertRedirect();

        $files = File::files(storage_path('app/private/scannedContacts'));

        $this->assertCount(1, $files);
        $json = json_decode(File::get($files[0]->getPathname()), true);

        $this->assertSame('Jane', $json['contact']['first_name']);
        $this->assertSame('14075551212', $json['contact']['normalized_phone']);
        $this->assertSame('ready', $json['status']);
    }

    public function test_manual_qr_first_encounter_stays_in_review_queue_until_marked_sent(): void
    {
        $this->post('/encounters/manual', [
            'first_name' => 'Avery',
            'phone' => '(407) 555-1212',
            'city' => 'Orlando',
        ])->assertRedirect();

        $this->get('/review-cards')
            ->assertOk()
            ->assertSee('Avery');

        $files = File::files(storage_path('app/private/scannedContacts'));
        $json = json_decode(File::get($files[0]->getPathname()), true);

        $this->post('/encounters/'.$json['encounter_id'].'/follow-up/sms')
            ->assertRedirect();

        $this->post('/encounters/'.$json['encounter_id'].'/mark-sent')
            ->assertRedirect();

        $this->get('/review-cards')
            ->assertOk()
            ->assertDontSee('Avery');
    }

    public function test_public_landing_page_marks_encounter_opened_and_contact_download_works(): void
    {
        $this->post('/encounters/manual', [
            'first_name' => 'Jordan',
            'email' => 'jordan@example.com',
            'city' => 'Orlando',
        ])->assertRedirect();

        $files = File::files(storage_path('app/private/scannedContacts'));
        $json = json_decode(File::get($files[0]->getPathname()), true);
        $json['public_page']['token'] = 'public-token-123';
        File::put($files[0]->getPathname(), json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->get('/j/public-token-123')
            ->assertOk()
            ->assertSee('Great meeting you');

        $updated = json_decode(File::get($files[0]->getPathname()), true);
        $this->assertSame(1, $updated['public_page']['open_count']);
        $this->assertNotNull($updated['public_page']['opened_at']);

        $this->get('/j/public-token-123/contact.json')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="jordan-owner-contact.json"');
    }

    public function test_location_lookup_resolves_city_and_region(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Winter Park, Orange County, Florida, United States',
                'address' => [
                    'city' => 'Winter Park',
                    'state_code' => 'FL',
                    'suburb' => 'Park Avenue',
                ],
            ], 200),
        ]);

        $this->get('/location/lookup?latitude=28.5972&longitude=-81.3510')
            ->assertOk()
            ->assertJson([
                'city' => 'Winter Park',
                'region' => 'FL',
                'label' => 'Park Avenue',
            ]);
    }
}
