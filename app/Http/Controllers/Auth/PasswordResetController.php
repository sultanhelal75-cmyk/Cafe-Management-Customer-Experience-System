<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordResetRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower(trim($request->email))]);
        }
        $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        Password::sendResetLink($request->only('email'));

        // Use the same message for registered and unregistered addresses.
        return back()->with('status', 'If an account exists for that email, a reset link will be sent. Check your inbox or try again later.');
    }

    public function edit(Request $request, string $token): View
    {
        $request->validate(['email' => ['nullable', 'string', 'email', 'max:254']]);

        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function update(PasswordResetRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->password = $password;
                    $user->remember_token = Str::random(60);
                    $user->save();
                    if (config('session.driver') === 'database') {
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                });
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link is invalid or expired. Please request a new one.']);
        }

        return redirect()->route('login')->with('status', 'Password reset. Please log in with your new password.');
    }
}
