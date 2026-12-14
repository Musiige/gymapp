<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $clients = User::where('role', 'client')->get();

        $selectedDate = $request->get('date')
            ? \Carbon\Carbon::parse($request->get('date'))->toDateString()
            : today()->toDateString();

        $clientIds = User::where('role', 'client')->pluck('id');
        $todayAttendance = Attendance::whereIn('user_id', $clientIds)
            ->whereDate('attended_at', $selectedDate)
            ->with('client')
            ->orderBy('attended_at')
            ->get();

        return view('trainer.attendance', compact('clients', 'todayAttendance', 'selectedDate'));
    }

    public function store(Request $request)
    {
       $request->validate([
            'client_id'       => ['required', 'exists:users,id'],
            'session_slot'    => ['required', 'in:morning,midday,evening'],
            'attendance_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

       $attendanceDate = $request->attendance_date
            ? \Carbon\Carbon::parse($request->attendance_date)->setTimeFrom(now())
            : now();

        // One check-in per day per client — regardless of slot or who marked it
        $already = Attendance::where('user_id', $request->client_id)
            ->whereDate('attended_at', $attendanceDate->toDateString())
            ->first();

        if ($already) {
            $msg = $already->marked_by === 'client'
                ? 'This client already checked themselves in on this day.'
                : 'Attendance already marked for this client on this day.';
            return back()->with('error', $msg);
        }

        Attendance::create([
            'user_id'      => $request->client_id,
            'trainer_id'   => Auth::id(),
            'session_slot' => $request->session_slot,
            'attended_at'  => $attendanceDate,
            'marked_by'    => 'trainer',
        ]);

        $date = $request->attendance_date ?? today()->toDateString();
        return redirect()->route('trainer.attendance', ['date' => $date])
            ->with('success', 'Attendance marked successfully.');
    }

      public function update(Request $request, $id)
    {
        $request->validate([
            'session_slot' => ['required', 'in:morning,midday,evening'],
        ]);

        $record = Attendance::findOrFail($id);
        $record->update(['session_slot' => $request->session_slot]);

        return $this->backTo($request)->with('success', 'Session updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $record = Attendance::findOrFail($id);
        $record->delete();

        return $this->backTo($request)->with('success', 'Attendance record deleted.');
    }

    /** Go back to the page the trainer came from; default to Mark Attendance. */
    private function backTo(Request $request)
    {
        $to = (string) $request->input('return_to', '');

        // Only trainer pages on this site, so it can't be used to redirect elsewhere
        if (str_starts_with($to, '/trainer/')) {
            return redirect($to);
        }

        return redirect()->route('trainer.attendance', [
            'date' => $request->input('redirect_date', today()->toDateString()),
        ]);
    }

        /** Monthly attendance overview: corporate vs non-corporate, per-client counts. */
    public function monthly(Request $request)
    {
        abort_unless(in_array(Auth::user()->role, ['trainer', 'admin'], true), 403);

        $d = AttendanceSummary::monthOverview($request->get('month'), $request->get('type', 'all'));

        return view('attendance.monthly', ['d' => $d, 'prefix' => 'trainer']);
    }
}
