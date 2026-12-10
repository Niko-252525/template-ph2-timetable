<?php

namespace App\Http\Controllers;

use App\Models\Course;

class CourseController extends Controller
{
    public function index()
    {
        // with('entries') で、各授業を指している時間割の行をまとめて取る（N+1 を防ぐ）
        $courses = Course::with('entries')
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('id')
            ->get();

        return view('courses.index', ['courses' => $courses]);
    }
}
