<?php

namespace Tests\Feature;

use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_tracks_are_seeded_without_duplicates(): void
    {
        $expected = [
            'Back-End', 'C++', 'Competition', 'Cybersecurity', 'Database',
            'Events Management', 'Flutter', 'Front-End', 'HR', 'Marketing',
            'Media and Photography', 'Network', 'Software Testing', 'UI/UX',
        ];

        $this->assertCount(count($expected), Track::all());

        foreach ($expected as $name) {
            $this->assertTrue(Track::where('name', $name)->exists(), "Track {$name} should exist");
        }

        $this->assertSame(count($expected), Track::select('slug')->distinct()->count(), 'track slugs are unique');
    }

    public function test_running_track_seeder_again_does_not_duplicate_tracks(): void
    {
        $this->artisan('db:seed', ['--class' => 'TrackSeeder']);

        $this->assertCount(14, Track::all());
    }
}
