<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Renders the role dashboards.
 *
 * PHASE 1 (foundation) note: these actions exist so every navigation target
 * resolves to a real route. The dashboards themselves are built in PHASE 3-5.
 * No data is queried yet — there is no journal persistence layer in this task.
 */
class DashboardController extends Controller
{
    public function guru(): View
    {
        return view('guru.dashboard');
    }

    public function kurikulum(): View
    {
        return view('kurikulum.dashboard');
    }

    public function tu(): View
    {
        return view('tu.dashboard');
    }
}
