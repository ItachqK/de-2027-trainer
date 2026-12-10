<?php

namespace App\Http\Controllers;

use App\Services\IntensivePlan;
use Illuminate\Http\Request;

class IntensiveController extends Controller
{
    public function index(Request $request, IntensivePlan $plan)
    {
        return view('intensive.index', [
            'intensive' => $plan->build($request->user()),
        ]);
    }
}
