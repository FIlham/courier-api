<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierIndexTest extends TestCase
{
    use RefreshDatabase;

    // a. pagination + sort default
    public function test_index_is_paginated_and_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Charlie']);
        Courier::factory()->create(['name' => 'Alpha']);
        Courier::factory()->create(['name' => 'Bravo']);

        $this->getJson('/api/couriers?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Bravo')
            ->assertJsonPath('meta.total', 3);
    }

    // b. override sort
    public function test_index_can_sort_by_registered_date(): void
    {
        Courier::factory()->create(['name' => 'Alpha', 'created_at' => now()->subDays(1)]);
        Courier::factory()->create(['name' => 'Bravo', 'created_at' => now()->subDays(3)]);

        $this->getJson('/api/couriers?sort=registered_at')
            ->assertJsonPath('data.0.name', 'Bravo');
    }

    // c. filter level
    public function test_index_filters_by_level(): void
    {
        foreach ([1, 2, 3, 4] as $level) {
            Courier::factory()->create(['level' => $level]);
        }

        $response = $this->getJson('/api/couriers?level=2,3')->assertOk();

        $this->assertEqualsCanonicalizing([2, 3], collect($response->json('data'))->pluck('level')->all());
    }

    // d. search
    public function test_index_search_matches_words_within_name(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Siti Rahma']);

        $this->getJson('/api/couriers?search=budi+agung')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    }

    // e. validasi parameter
    public function test_index_rejects_invalid_parameters(): void
    {
        $this->getJson('/api/couriers?level=9')->assertUnprocessable();
        $this->getJson('/api/couriers?sort=foo')->assertUnprocessable();
    }
}
