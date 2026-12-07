<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourierStoreUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budiono Hadi Agung',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'level' => 3,
        ], $override);
    }

    public function test_store_saves_courier_to_database(): void
    {
        $this->postJson('/api/couriers', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Budiono Hadi Agung');

        $this->assertDatabaseHas('couriers', ['phone' => '081234567890', 'level' => 3]);
    }

    #[DataProvider('invalidPayloads')]
    public function test_store_rejects_invalid_input(array $override, string $field): void
    {
        $this->postJson('/api/couriers', $this->validPayload($override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('couriers', 0);
    }

    public static function invalidPayloads(): array
    {
        return [
            'name kosong' => [['name' => ''], 'name'],
            'level 0' => [['level' => 0], 'level'],
            'level 6' => [['level' => 6], 'level'],
            'email salah' => [['email' => 'bukan-email'], 'email'],
            'phone salah' => [['phone' => 'abc'], 'phone'],
        ];
    }

    public function test_store_rejects_duplicate_phone(): void
    {
        Courier::factory()->create(['phone' => '081234567890']);

        $this->postJson('/api/couriers', $this->validPayload())
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    public function test_update_changes_data_in_database(): void
    {
        $courier = Courier::factory()->create(['level' => 1]);

        $this->putJson("/api/couriers/{$courier->id}", $this->validPayload(['level' => 5]))
            ->assertOk();

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'level' => 5]);
    }

    public function test_update_allows_keeping_own_unique_values(): void
    {
        $courier = Courier::factory()->create(['phone' => '081234567890']);

        $this->putJson("/api/couriers/{$courier->id}", $this->validPayload())
            ->assertOk();
    }
}
