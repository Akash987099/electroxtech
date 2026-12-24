<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Services\DeliveryQuote;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeliveryQuoteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.delivery_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::setDefaultConnection('delivery_test');
        Schema::create('store', function (Blueprint $table) {
            $table->id(); $table->string('latitude')->nullable(); $table->string('longitude')->nullable();
        });
    }

    public function test_quote_uses_each_addresses_coordinates_instead_of_stored_distance(): void
    {
        DB::table('store')->insert(['latitude' => '28.6139', 'longitude' => '77.2090']);
        $service = new DeliveryQuote();
        $near = $service->forAddress(new Address(['lat' => '28.6149', 'lng' => '77.2090', 'distance' => 8868.8]));
        $far = $service->forAddress(new Address(['lat' => '28.7139', 'lng' => '77.2090', 'distance' => 8868.8]));
        $this->assertSame(0.11, $near['distance']);
        $this->assertSame(0.55, $near['charge']);
        $this->assertGreaterThan($near['charge'], $far['charge']);
        $this->assertSame(round($far['distance'] * 5, 2), $far['charge']);
    }

    public function test_missing_or_placeholder_coordinates_do_not_produce_a_charge(): void
    {
        DB::table('store')->insert(['latitude' => '28.6139', 'longitude' => '77.2090']);
        $service = new DeliveryQuote();
        $this->assertNull($service->forAddress(new Address(['lat' => '0', 'lng' => '0'])));
        $this->assertStringContainsString('Address location', $service->unavailableReason(new Address(['lat' => '0', 'lng' => '0'])));
        $this->assertNull($service->forAddress(new Address(['lat' => null, 'lng' => '77'])));
        DB::table('store')->update(['latitude' => '0', 'longitude' => '0']);
        $this->assertNull($service->forAddress(new Address(['lat' => '28.6', 'lng' => '77.2'])));
        $this->assertStringContainsString('Store location', $service->unavailableReason(new Address(['lat' => '28.6', 'lng' => '77.2'])));
    }
}
