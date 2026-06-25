<?php

namespace Tests\Unit;

use App\Support\EncounterRepository;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EncounterRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/private'));
    }

    public function test_repository_persists_and_finds_encounter(): void
    {
        $repository = app(EncounterRepository::class);

        $encounter = $repository->create([
            'contact' => [
                'first_name' => 'Chris',
                'normalized_phone' => '14075551212',
                'normalized_email' => 'owner@example.com',
            ],
        ]);

        $found = $repository->find($encounter['encounter_id']);

        $this->assertNotNull($found);
        $this->assertSame('Chris', $found['contact']['first_name']);
    }
}
