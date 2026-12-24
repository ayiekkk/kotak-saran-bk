<?php

namespace App\Http\Controllers;

use App\Models\Division;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DivisionController extends Controller
{
    
    
    public function index() {
        return Inertia::render('Admin/Division/Index');
    }

    public function create() {
        return Inertia::render('Admin/Division/Create');
    }

    public function edit(Division $division) {
        return Inertia::render('Admin/Division/Edit', [
            'division_id' => $division->id
        ]);
    }
}
