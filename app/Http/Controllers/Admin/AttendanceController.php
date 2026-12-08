<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AttendanceSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /** Monthly attendance overview: corporate vs non-corporate, per-client counts. */
    public function monthly(Request $request)
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);

        $d = AttendanceSummary::monthOverview($request->get('month'), $request->get('type', 'all'));

        return view('attendance.monthly', ['d' => $d, 'prefix' => 'admin']);
    }
}
