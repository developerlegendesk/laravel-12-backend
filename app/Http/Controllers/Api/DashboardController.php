<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/admin/dashboard
     */
    public function admin(Request $request)
    {
        $today = Carbon::today();

        $totalEmployees = User::where('role', '!=', 'super_admin')->where('status', 'active')->count();
        $presentToday = Attendance::whereDate('date', $today)->whereIn('status', ['present', 'late'])->count();
        $onLeaveToday = Leave::where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();
        $lateToday = Attendance::whereDate('date', $today)->where('status', 'late')->count();
        $absentToday = max($totalEmployees - $presentToday - $onLeaveToday, 0);

        $monthlyAttendance = Attendance::whereMonth('date', $today->month)
            ->whereYear('date', $today->year)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return $this->success('OK', [
            'total_employees' => $totalEmployees,
            'present_today' => $presentToday,
            'absent_today' => $absentToday,
            'on_leave_today' => $onLeaveToday,
            'late_today' => $lateToday,
            'attendance_percentage' => $totalEmployees > 0 ? round(($presentToday / $totalEmployees) * 100, 1) : 0,
            'monthly_attendance_breakdown' => $monthlyAttendance,
            'pending_leave_requests' => Leave::whereIn('status', ['pending', 'manager_approved'])->count(),
            'pending_device_approvals' => \App\Models\Device::where('is_approved', false)->count(),
        ]);
    }

    /**
     * GET /api/employee/dashboard
     */
    public function employee(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();

        $todayAttendance = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first();

        $balances = LeaveBalance::with('leaveType')
            ->where('user_id', $user->id)
            ->where('year', now()->year)
            ->get()
            ->map(fn ($b) => [
                'leave_type' => $b->leaveType->name,
                'remaining_days' => $b->remaining_days,
            ]);

        $monthAttendance = Attendance::where('user_id', $user->id)
            ->whereMonth('date', $today->month)
            ->whereYear('date', $today->year)
            ->get();

        return $this->success('OK', [
            'today_status' => $todayAttendance?->status ?? 'not_marked',
            'time_in' => $todayAttendance?->time_in,
            'time_out' => $todayAttendance?->time_out,
            'working_hours_today' => $todayAttendance?->working_hours,
            'leave_balance' => $balances,
            'pending_leave_requests' => Leave::where('user_id', $user->id)->whereIn('status', ['pending', 'manager_approved'])->count(),
            'monthly_present_days' => $monthAttendance->whereIn('status', ['present', 'late'])->count(),
            'monthly_absent_days' => $monthAttendance->where('status', 'absent')->count(),
            'monthly_late_days' => $monthAttendance->where('status', 'late')->count(),
        ]);
    }

    /**
     * GET /api/manager/dashboard
     */
    public function manager(Request $request)
    {
        $user = $request->user();
        $teamIds = $user->subordinates()->pluck('id');
        $today = Carbon::today();

        $presentToday = Attendance::whereIn('user_id', $teamIds)->whereDate('date', $today)->whereIn('status', ['present', 'late'])->count();

        return $this->success('OK', [
            'team_size' => $teamIds->count(),
            'present_today' => $presentToday,
            'pending_leave_approvals' => Leave::whereIn('user_id', $teamIds)->where('status', 'pending')->count(),
            'pending_regularizations' => \App\Models\Regularization::whereIn('user_id', $teamIds)->where('status', 'pending')->count(),
        ]);
    }

    /**
     * GET /api/admin/reports/attendance?from=&to=&department_id=
     */
    public function attendanceReport(Request $request)
    {
        $query = Attendance::with('user:id,name,employee_id,department_id')
            ->when($request->from, fn ($q) => $q->whereDate('date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('date', '<=', $request->to))
            ->when($request->department_id, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('department_id', $request->department_id)));

        return $this->success('OK', $query->orderByDesc('date')->paginate($request->get('per_page', 50)));
    }

    /**
     * GET /api/admin/reports/leaves?from=&to=
     */
    public function leaveReport(Request $request)
    {
        $query = Leave::with(['user:id,name,employee_id', 'leaveType'])
            ->when($request->from, fn ($q) => $q->whereDate('start_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('end_date', '<=', $request->to))
            ->when($request->status, fn ($q) => $q->where('status', $request->status));

        return $this->success('OK', $query->orderByDesc('start_date')->paginate($request->get('per_page', 50)));
    }
}
