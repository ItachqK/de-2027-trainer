<?php

namespace App\Http\Controllers;

use App\Support\PracticeAudit;
use Illuminate\Http\Request;

class PracticeController extends Controller
{
    public function index(Request $request)
    {
        $audit = (new PracticeAudit((string) config('handbook.practice_path')))->run();

        $meta = collect(config('handbook.chapters', []))
            ->mapWithKeys(fn (array $chapter) => [$chapter['slug'] => $chapter]);

        return view('practice.index', [
            'audit' => $audit,
            'meta' => $meta,
        ]);
    }
}
