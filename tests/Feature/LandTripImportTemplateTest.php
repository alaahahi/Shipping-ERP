<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\LandTripStatus;
use App\Enums\Permission;
use App\Models\Company;
use App\Models\Country;
use App\Models\LandTrip;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LandTripImportTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_template_headers_match_import_fields_and_do_not_contain_a_fake_car(): void
    {
        [$user, $trip] = $this->makeTrip();
        $response = $this->actingAs($user)->get(route('land-trips.import.template', $trip));

        $response->assertOk();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'land-trip-template-');
        file_put_contents($temporaryFile, $response->streamedContent());
        try {
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();
            $headers = array_map('trim', $sheet->rangeToArray('A1:H1')[0]);

            $this->assertSame(['Vehicle Model', 'VIN', 'CMR', 'Color', 'Year', 'Consignee', 'Status', 'Notes'], $headers);
            $this->assertSame([], array_filter($sheet->rangeToArray('A2:H2')[0]));

            $service = app(\App\Services\LandTripExcelImportService::class);
            $mapMethod = new \ReflectionMethod($service, 'mapColumns');
            $mapMethod->setAccessible(true);
            $recognized = $mapMethod->invoke($service, $headers);
            $this->assertSame(['model' => 0, 'vin' => 1, 'cmr' => 2, 'color' => 3, 'year' => 4, 'consignee' => 5, 'status' => 6, 'notes' => 7], $recognized);
        } finally {
            @unlink($temporaryFile);
        }
    }

    public function test_header_names_keep_vehicle_model_and_cmr_fields_correct_when_column_order_changes(): void
    {
        $service = app(\App\Services\LandTripExcelImportService::class);
        $mapMethod = new \ReflectionMethod($service, 'mapColumns');
        $mapMethod->setAccessible(true);
        $map = $mapMethod->invoke($service, ['CMR', 'Notes', 'VIN', 'Vehicle Model', 'Consignee', 'Status', 'Year', 'Color']);

        $this->assertSame(3, $map['model']);
        $this->assertSame(2, $map['vin']);
        $this->assertSame(0, $map['cmr']);
        $this->assertNotSame($map['model'], $map['cmr']);
    }

    private function makeTrip(): array
    {
        $user = User::factory()->create();
        $user->givePermissionTo([Permission::LandTripsView->value, Permission::LandTripsManage->value]);
        $company = Company::query()->create(['name' => 'Template Test Co', 'is_active' => true]);
        $trip = LandTrip::query()->create([
            'cmr_number' => 'CMR-TEMPLATE',
            'driver_name' => 'Driver',
            'from_country_id' => Country::query()->where('iso_code', 'IQ')->value('id'),
            'to_country_id' => Country::query()->where('iso_code', 'TR')->value('id'),
            'departure_date' => '2026-08-01',
            'company_id' => $company->id,
            'freight_amount' => 0,
            'currency' => Currency::USD,
            'status' => LandTripStatus::Draft,
            'created_by' => $user->id,
        ]);

        return [$user, $trip];
    }

}
