<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Settings\SymposiumSettings;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __invoke(Department $department, SymposiumSettings $symposium): View
    {
        abort_unless($symposium->multi_department && $department->is_active, 404);

        return view('departments.show', [
            'department' => $department,
            'events' => $department->events()->published()->ordered()->get()->each->setRelation('departmentRecord', $department),
        ]);
    }
}
