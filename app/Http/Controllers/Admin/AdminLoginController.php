<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $username = trim($request->string('username')->toString());
        $key = 'admin-login:'.hash('sha256', Str::lower($username).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->lockedResponse($request, $key);
        }

        if (Auth::attempt(['username' => $username, 'password' => $request->string('password')->toString()])) {
            $request->session()->regenerate();
            RateLimiter::clear($key);

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($key, 60);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->lockedResponse($request, $key);
        }

        return back()->withInput($request->only('username'))->withErrors([
            'username' => 'Неверный логин или пароль.',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function lockedResponse(Request $request, string $key): RedirectResponse
    {
        $seconds = max(1, RateLimiter::availableIn($key));

        return back()
            ->withInput($request->only('username'))
            ->withErrors(['username' => "Слишком много попыток входа. Повторите через {$seconds} сек."])
            ->setStatusCode(429);
    }
}
