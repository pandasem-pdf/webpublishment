<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MeterReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_decreasing_reading_is_rejected_and_not_stored(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($asset)->create([
            'hours' => 1000,
            'recorded_at' => now()->subHour(),
        ]);

        $this->actingAs($technician)->post(route('assets.meter-readings.store', $asset), [
            'hours' => 900,
            'recorded_at' => now()->format('Y-m-d H:i:s'),
            'notes' => 'Invalid rollback attempt',
        ])->assertSessionHasErrors('hours');

        $this->assertSame(1, MeterReading::query()->count());
        $this->assertEquals(1000, (float) $asset->fresh()->currentHours());
    }

    public function test_equal_reading_is_accepted(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($asset)->create([
            'hours' => 1000,
            'recorded_at' => now()->subHour(),
        ]);

        $this->actingAs($technician)->post(route('assets.meter-readings.store', $asset), [
            'hours' => 1000,
            'recorded_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('assets.show', $asset));

        $this->assertSame(2, MeterReading::query()->count());
    }

    public function test_viewer_cannot_record_meter_reading(): void
    {
        $viewer = User::factory()->viewer()->create();
        $asset = Asset::factory()->metered()->create();

        $this->actingAs($viewer)->post(route('assets.meter-readings.store', $asset), [
            'hours' => 100,
            'recorded_at' => now()->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $this->assertSame(0, MeterReading::query()->count());
    }

    public function test_reading_cannot_be_backdated_before_previous_reading(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->metered()->create();
        MeterReading::factory()->for($asset)->create([
            'hours' => 1000,
            'recorded_at' => now()->subDay(),
        ]);

        $this->actingAs($technician)->post(route('assets.meter-readings.store', $asset), [
            'hours' => 1100,
            'recorded_at' => now()->subDays(2)->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('recorded_at');

        $this->assertSame(1, MeterReading::query()->count());
    }
}
