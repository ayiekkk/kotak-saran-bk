<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function index() {
        return Inertia::render("Admin/Report/Index");
    }

    public function mailbox() {
        return Inertia::render("Admin/Report/Mailbox");
    }
}
