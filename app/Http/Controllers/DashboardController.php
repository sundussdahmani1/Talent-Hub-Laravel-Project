<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\Quota;
use App\Services\Reports;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request, Reports $reports)
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'data' => $reports->dashboard(),
            'usage' => Quota::usage(app('company')),
            'mentions' => Note::with('user')->whereJsonContains('mentions', $user->id)->latest()->limit(5)->get(),
        ]);
    }
}
