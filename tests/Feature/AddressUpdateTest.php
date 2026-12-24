<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AddressController;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddressUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.address_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('address_test');
        Schema::create('user_address', function (Blueprint $table) {
            $table->id(); $table->integer('user_id'); $table->string('address');
            $table->string('person')->nullable(); $table->string('contact')->nullable();
            $table->string('landmark')->nullable(); $table->string('address_type')->nullable();
            $table->boolean('is_default')->default(false); $table->float('lat')->nullable();
            $table->float('lng')->nullable(); $table->float('distance')->default(0);
            $table->string('time')->default('0 min'); $table->timestamps();
            foreach (['country', 'state', 'district', 'tehsil', 'block', 'village', 'street'] as $column) {
                $table->string($column)->nullable();
            }
        });
        Schema::create('store', function (Blueprint $table) {
            $table->id(); $table->string('latitude')->nullable(); $table->string('longitude')->nullable();
        });
        Auth::shouldUse('web');
        Auth::guard('web')->setUser(new GenericUser(['id' => 1]));
    }

    public function test_add_and_update_accept_latitude_and_longitude(): void
    {
        DB::table('store')->insert(['latitude' => '28.6139', 'longitude' => '77.2090']);
        $controller = new AddressController();
        $response = $controller->addAddress(Request::create('/', 'POST', [
            'name' => 'abhishek kumar', 'address' => 'Dadri, Gautam Buddha Nagar, Uttar Pradesh, 201014, India',
            'landmark' => 'Tundla', 'receiverPerson' => 'abhishek kumar', 'receiverContact' => '07906948573',
            'is_default' => false, 'address_type' => 'Home',
            'latitude' => 28.635457502217623, 'longitude' => 77.39659672774985,
        ]));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEqualsWithDelta(28.635457502217623, $response->getData(true)['data']['latitude'], 0.00001);
        $this->assertEqualsWithDelta(77.39659672774985, $response->getData(true)['data']['longitude'], 0.00001);
        $saved = DB::table('user_address')->first();
        $this->assertSame('abhishek kumar', $saved->person);
        $this->assertSame('07906948573', $saved->contact);
        $this->assertEquals(0, $saved->is_default);
        $this->assertEqualsWithDelta(28.635457502217623, $saved->lat, 0.00001);
        $this->assertEqualsWithDelta(77.39659672774985, $saved->lng, 0.00001);
        $this->assertGreaterThan(0, $saved->distance);
        $response = $controller->updateAddress(Request::create('/', 'POST', [
            'id' => $saved->id, 'name' => 'abhishek kumar', 'address' => 'Dadri, Gautam Buddha Nagar, Uttar Pradesh, 201014, India',
            'landmark' => 'Tundla', 'receiverPerson' => 'abhishek kumar', 'receiverContact' => '07906948573',
            'is_default' => false, 'address_type' => 'Home', 'latitude' => 28.635457502217623, 'longitude' => 77.39659672774985,
        ]));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEqualsWithDelta(28.635457502217623, $response->getData(true)['data']['latitude'], 0.00001);
        $this->assertEqualsWithDelta(77.39659672774985, $response->getData(true)['data']['longitude'], 0.00001);
        $this->assertDatabaseHas('user_address', ['id' => $saved->id, 'person' => 'abhishek kumar', 'contact' => '07906948573', 'is_default' => 0]);
        $list = $controller->userAddress(Request::create('/', 'GET'))->getData(true)['data'];
        $this->assertEqualsWithDelta(28.635457502217623, $list[0]['latitude'], 0.00001);
        $this->assertEqualsWithDelta(77.39659672774985, $list[0]['longitude'], 0.00001);
    }

    public function test_update_accepts_frontend_aliases_and_preserves_omitted_values(): void
    {
        DB::table('user_address')->insert(['id' => 1, 'user_id' => 1, 'address' => 'Old', 'person' => 'Old name', 'contact' => '9999999999', 'lat' => 28, 'lng' => 77, 'distance' => 5, 'time' => '10 min']);
        $response = (new AddressController())->updateAddress(Request::create('/', 'POST', [
            'id' => 1, 'address' => 'New', 'receiverPerson' => 'New name', 'receiverContact' => '8888888888',
        ]));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('user_address', ['id' => 1, 'person' => 'New name', 'contact' => '8888888888', 'lat' => 28, 'lng' => 77, 'distance' => 5]);
    }

    public function test_coordinate_validation_and_legacy_names(): void
    {
        DB::table('user_address')->insert(['id' => 1, 'user_id' => 1, 'address' => 'Home']);
        $controller = new AddressController();
        $response = $controller->updateAddress(Request::create('/', 'POST', ['id' => 1, 'lat' => 28.6, 'lng' => 77.2]));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('user_address', ['id' => 1, 'lat' => 28.6, 'lng' => 77.2]);
        $response = $controller->updateAddress(Request::create('/', 'POST', ['id' => 1, 'latitude' => 91]));
        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('latitude', $response->getData(true)['errors']);
    }

    public function test_coordinates_and_ownership_are_checked(): void
    {
        DB::table('user_address')->insert(['id' => 1, 'user_id' => 1, 'address' => 'Old']);
        DB::table('user_address')->insert(['id' => 2, 'user_id' => 2, 'address' => 'Other']);
        $controller = new AddressController();
        $response = $controller->updateAddress(Request::create('/', 'POST', ['id' => 1, 'latitude' => '0', 'longitude' => '0']));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('user_address', ['id' => 1, 'lat' => 0, 'lng' => 0]);
        $this->assertSame(404, $controller->updateAddress(Request::create('/', 'POST', ['id' => 2, 'address' => 'Changed']))->getStatusCode());
        $this->assertSame(422, $controller->updateAddress(Request::create('/', 'POST', ['id' => 1, 'receiverContact' => '3243423423452355']))->getStatusCode());
    }
}
