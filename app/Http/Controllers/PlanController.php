<?php

namespace App\Http\Controllers;

use App\Services\IntensivePlan;
use App\Services\PlanBuilder;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request, PlanBuilder $builder, IntensivePlan $intensive)
    {
        $user = $request->user();
        $intensivePlan = $intensive->build($user);

        return view('plan.index', [
            'plan' => $builder->build($user),
            'intensive' => [
                'percent' => $intensivePlan['percent'],
                'done' => $intensivePlan['done'],
                'total' => $intensivePlan['total'],
                'current' => $intensivePlan['current'],
                'finished' => $intensivePlan['finished'],
                'days' => count($intensivePlan['days']),
                'hours' => (int) round($intensivePlan['minutes'] / 60),
            ],
        ]);
    }
}
