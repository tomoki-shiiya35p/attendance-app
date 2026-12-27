<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

// トップページは一般ログイン画面へリダイレクト
Route::get('/', function () {
    return redirect('/login');
});

// 管理者ログイン画面（PG07：未ログイン時のみ表示）
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', function () {
        return view('admin.admin-login');
    })->name('admin.login');

    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
        ->name('admin.login.store');
});

// 一般ユーザー保護ルート（仮の遷移先：マイルストーン5で本実装）
Route::middleware(['auth'])->group(function () {
    Route::get('/attendance', function () {
        $user = Auth::user();
        $user->attendance_status = $user->attendance_status ?? '勤務外';
        $now = Carbon::now();

        return view('user.attendance-register', [
            'user' => $user,
            'formattedDate' => $now->isoFormat('YYYY年M月D日(ddd)'),
            'formattedTime' => $now->format('H:i'),
        ]);
    })->name('attendance.index');
});

// 管理者保護ルート（仮の遷移先：マイルストーン7で本実装）
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('admin.logout');

    Route::get('/attendance/list', function () {
        $date = Carbon::today();

        return view('admin.admin-attendance-list', [
            'date' => $date,
            'previousDay' => $date->copy()->subDay()->toDateString(),
            'nextDay' => $date->copy()->addDay()->toDateString(),
            'users' => collect(),
            'attendanceRecords' => collect(),
        ]);
    })->name('admin.attendance.list');
});