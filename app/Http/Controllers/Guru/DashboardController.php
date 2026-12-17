<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Support\GuruDashboardSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PHASE 3 — Guru Dashboard (frames `ftW0c` desktop, `W0bn1m` mobile).
 *
 * Every figure on the page is derived from the signed-in teacher's own rows;
 * nothing is hardcoded in the view.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = $request->user();

        return view('guru.dashboard', [
            'summary' => new GuruDashboardSummary($teacher),
            'teacher' => $teacher,
        ]);
    }
}