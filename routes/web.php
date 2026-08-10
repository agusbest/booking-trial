<?php

use App\Models\ParentUser;
use App\Models\TrialClass;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $parents = ParentUser::query()
        ->with('students')
        ->orderBy('name')
        ->get();

    $parentData = $parents->map(fn($parent) => [
        'id' => $parent->id,
        'students' => $parent->students->map(fn($student) => [
            'id' => $student->id,
            'name' => $student->name,
        ])->values(),
    ])->values();

    $trialClasses = TrialClass::query()
        ->withCount([
            'bookings as confirmed_count' => fn($query) =>
            $query->where('status', 'confirmed'),
        ])
        ->orderBy('starts_at')
        ->get();

    return view('booking', compact(
        'parents',
        'parentData',
        'trialClasses'
    ));
});
