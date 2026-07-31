<?php

namespace App\Http\Controllers\Api;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Holiday;
use App\Models\Office;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    // --- Departments ---
    public function departments()
    {
        return $this->success('OK', Department::where('is_active', true)->get());
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'code' => 'nullable|string|unique:departments,code']);

        return $this->success('Department created.', Department::create($data), 201);
    }

    // --- Designations ---
    public function designations()
    {
        return $this->success('OK', Designation::where('is_active', true)->get());
    }

    public function storeDesignation(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:255']);

        return $this->success('Designation created.', Designation::create($data), 201);
    }

    // --- Offices (for geofencing) ---
    public function offices()
    {
        return $this->success('OK', Office::where('is_active', true)->get());
    }

    public function storeOffice(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'nullable|integer|min:10|max:5000',
        ]);

        return $this->success('Office location created.', Office::create($data), 201);
    }

    public function updateOffice(Request $request, Office $office)
    {
        $office->update($request->validate([
            'name' => 'sometimes|string|max:255',
            'address' => 'nullable|string',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'radius_meters' => 'sometimes|integer|min:10|max:5000',
            'is_active' => 'boolean',
        ]));

        return $this->success('Office location updated.', $office);
    }

    // --- Holidays ---
    public function holidays()
    {
        return $this->success('OK', Holiday::orderBy('date')->get());
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'is_recurring_yearly' => 'boolean',
        ]);

        return $this->success('Holiday created.', Holiday::create($data), 201);
    }
}
