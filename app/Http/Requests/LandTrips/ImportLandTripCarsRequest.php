<?php

namespace App\Http\Requests\LandTrips;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class ImportLandTripCarsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LandTripsManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required_without:spreadsheet_url', 'file', 'mimes:xlsx,xls,csv', 'max:15360'],
            'spreadsheet_url' => ['required_without:file', 'nullable', 'url', 'max:2048', 'regex:~^https://docs\.google\.com/spreadsheets/d/[A-Za-z0-9_-]+(?:/|\?|$)~', 'prohibited_with:file'],
        ];
    }
}
