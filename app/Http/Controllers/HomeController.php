<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $activeActivity = Activity::active()->latest('id')->first();
        $totalStudents = Student::count();

        $registeredCount = $activeActivity
            ? Attendance::where('activity_id', $activeActivity->id)
                ->where('status', Attendance::STATUS_HADIR)
                ->distinct('student_id')
                ->count('student_id')
            : 0;

        $unregisteredCount = max(0, $totalStudents - $registeredCount);

        return view('landing.index', [
            'mhs' => $totalStudents,
            'registed' => $registeredCount,
            'unregist' => $unregisteredCount,
            'activeActivity' => $activeActivity,
        ]);
    }
}
