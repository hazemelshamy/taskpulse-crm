<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the CRM login page.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return view('auth.login');
    }

    /**
     * Handle incoming authentication request.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $remember = (bool) $request->filled('remember');

        // Allow login by email or name
        $loginField = filter_var($credentials['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        
        $attempt = [
            $loginField => $credentials['email'],
            'password'  => $credentials['password'],
        ];

        if (Auth::attempt($attempt, $remember)) {
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        // Check if there are no users in system yet (Initial bootstrap fallback)
        if (User::count() === 0 && ($credentials['email'] === 'admin@example.com' || $credentials['email'] === 'admin')) {
            $admin = User::create([
                'name'     => 'System Admin',
                'email'    => 'admin@example.com',
                'password' => Hash::make($credentials['password']),
                'role'     => 'admin',
            ]);
            Auth::login($admin, true);
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password provided.',
        ])->onlyInput('email');
    }

    /**
     * Log user out of the CRM session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Get currently authenticated user details (for SPA frontend).
     */
    public function currentUser(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['authenticated' => false, 'user' => null], 401);
        }

        return response()->json([
            'authenticated' => true,
            'user' => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'role'       => $user->role,
                'avatar'     => $user->avatar_url ?? $user->avatar,
            ]
        ]);
    }
}
