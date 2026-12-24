<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $divisions = Division::all();

        return response()->json([
            'message' => 'Daftar divisi berhasil diambil',
            'data' => $divisions
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')]
        ]);

        $division = Division::create([
            'name' => $validated['name']
        ]);

        return response()->json([
            'message' => 'Divisi berhasil ditambah',
            'data' => $division
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Division $division)
    {

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $division = Division::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('divisions', 'name')->ignore($division->id)]
        ]);

        $division->update($validated);

        return response()->json([
            'message' => 'Divisi berhasil diperbarui',
            'data' => $division->fresh()
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $division = Division::findOrFail($id);

        $division->delete();

        return response()->json([
            'message' => 'Divisi berhasil dihapus'
        ]);
    }
}
