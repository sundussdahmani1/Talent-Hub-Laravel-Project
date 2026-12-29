<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CandidatePortalController extends Controller
{
    public function show(Request $request)
    {
        $candidate = $request->attributes->get('candidate');
        $applications = $candidate->applications()->with(['offer', 'stage'])->latest('applied_at')->get();

        return view('portal.candidate', compact('candidate', 'applications'));
    }
}
