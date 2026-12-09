<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Show the login form
    public function showLogin()
    {
        return view('auth.login');
    }

    // Handle the login form
    public function login(Request $request)
    {
        // 1. Validate the submitted credentials
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        // 2. Attempt authentication
        if (Auth::attempt($credentials)) {
            // 3. Regenerate the session
            $request->session()->regenerate();

            // 4. Redirect into the application
            return redirect()->intended(route('courses.index'));
        }

        // 5. Same error for wrong email or wrong password
        return back()
            ->withErrors(['email' => 'The provided credentials do not match our records.'])
            ->onlyInput('email');
    }

    // Show the register form
    public function showRegister()
    {
        return view('auth.register');
    }

    // Handle the register form
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Only these three fields are saved. Role is never taken from the form.
        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('courses.index')
            ->with('success', "Welcome, {$user->name}! Your account has been created.");
    }

    // Handle logout (POST)
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'You have been logged out.');
    }
}