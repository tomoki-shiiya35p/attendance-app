<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 1. Fortify標準のLoginRequestを自作のLoginRequestに差し替え
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);

        // 2. ログイン後の遷移先をロールごとに分岐（FN005 / 管理者遷移）
        $this->app->instance(LoginResponse::class, new class implements LoginResponse {
            public function toResponse($request)
            {
                $user = $request->user();
                if ($user && $user->role === User::ROLE_ADMIN) {
                    return redirect('/admin/attendance/list');
                }

                return redirect(config('fortify.home', '/attendance'));
            }
        });

        // 3. ログアウト後の遷移先を分岐（FN013 / FN017）
        $this->app->instance(LogoutResponse::class, new class implements LogoutResponse {
            public function toResponse($request)
            {
                if ($request->boolean('is_admin') || $request->is('admin/*')) {
                    return redirect('/admin/login');
                }

                return redirect('/login');
            }
        });
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);

        // 会員登録画面（PG01：提供テンプレートに合わせる）
        Fortify::registerView(function () {
            return view('user.register');
        });

        // 一般ログイン画面（PG02：提供テンプレートに合わせる）
        Fortify::loginView(function () {
            return view('user.user-login');
        });

        // メール認証誘導画面（FN012：提供テンプレートに合わせる）
        Fortify::verifyEmailView(function () {
            return view('auth.verify-email');
        });


        // ログイン認証処理（URLが admin/login かどうかでロールを判定：FN009 / FN016）
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->email)->first();

            $isAdminLogin = $request->is('admin/login');
            $expectedRole = $isAdminLogin ? User::ROLE_ADMIN : User::ROLE_USER;

            if ($user && $user->role === $expectedRole && Hash::check($request->password, $user->password)) {
                return $user;
            }

            throw ValidationException::withMessages([
                'email' => ['ログイン情報が登録されていません'],
            ]);
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->email;

            return Limit::perMinute(10)->by($email . $request->ip());
        });
    }
}