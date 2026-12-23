<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Track;

/**
 * Seeds the organization tracks. Idempotent: uses firstOrCreate by slug so
 * re-running never creates duplicates.
 *
 * Note: the requirement text says "13 tracks" but lists 14 names including
 * UI/UX. All 14 listed names are preserved; see docs/IMPLEMENTATION_PLAN.md.
 */
class TrackSeeder extends Seeder
{
    /**
     * @var array<string, array{name: string, category: string, description?: string}>
     */
    public const TRACKS = [
        ['name' => 'Back-End', 'category' => 'technical', 'description' => 'Server-side development track.'],
        ['name' => 'C++', 'category' => 'technical', 'description' => 'C++ development track.'],
        ['name' => 'Competition', 'category' => 'technical', 'description' => 'Competitive programming track.'],
        ['name' => 'Cybersecurity', 'category' => 'technical', 'description' => 'Information security track.'],
        ['name' => 'Database', 'category' => 'technical', 'description' => 'Database administration and development track.'],
        ['name' => 'Events Management', 'category' => 'operational', 'description' => 'Events planning and management track.'],
        ['name' => 'Flutter', 'category' => 'technical', 'description' => 'Flutter mobile development track.'],
        ['name' => 'Front-End', 'category' => 'technical', 'description' => 'Front-end web development track.'],
        ['name' => 'HR', 'category' => 'hr', 'description' => 'Human resources track.'],
        ['name' => 'Marketing', 'category' => 'operational', 'description' => 'Marketing track.'],
        ['name' => 'Media and Photography', 'category' => 'operational', 'description' => 'Media production and photography track.'],
        ['name' => 'Network', 'category' => 'technical', 'description' => 'Networking and infrastructure track.'],
        ['name' => 'Software Testing', 'category' => 'technical', 'description' => 'Quality assurance and software testing track.'],
        ['name' => 'UI/UX', 'category' => 'technical', 'description' => 'User interface and user experience design track.'],
    ];

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        foreach (self::TRACKS as $track) {
            $slug = \Illuminate\Support\Str::slug($track['name']);

            Track::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $track['name'],
                    'slug' => $slug,
                    'description' => $track['description'] ?? null,
                    'category' => $track['category'],
                    'is_active' => true,
                ]
            );
        }
    }
}
