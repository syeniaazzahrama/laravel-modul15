<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Models\Employee;

class HomeController extends Controller
{
    public function index()
    {
        $pageTitle = 'Home';

        return view('home', [
            'pageTitle' => $pageTitle,
        ]);
    }

    public function chartData()
    {
        $positions = Position::withCount('employees')->get();

        $ageGroups = [
            '20–29 Tahun' => Employee::whereBetween('age', [20, 29])->count(),
            '30–39 Tahun' => Employee::whereBetween('age', [30, 39])->count(),
            '40–50 Tahun' => Employee::whereBetween('age', [40, 50])->count(),
        ];

        return response()->json([
            'positionLabels' => $positions->pluck('name'),
            'positionCounts' => $positions->pluck('employees_count'),
            'ageLabels' => array_keys($ageGroups),
            'ageCounts' => array_values($ageGroups),
        ]);
    }
}
