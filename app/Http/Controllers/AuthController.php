<?php

namespace App\Http\Controllers;

use App\Support\Form;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|string|max:255', 'password' => 'required|string|max:255'], [], ['email' => 'correo o cédula']);
        // Máximo 5 intentos fallidos por minuto para el mismo correo desde la misma máquina.
        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            Log::warning('Ingreso bloqueado por exceso de intentos', ['correo' => $data['email'], 'ip' => $request->ip()]);

            return back()->withErrors(['email' => 'Demasiados intentos. Espere '.RateLimiter::availableIn($key).' segundos e inténtelo de nuevo.'])->onlyInput('email');
        }
        if (! $this->attempt($data['email'], $data['password'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            Log::notice('Ingreso fallido', ['correo' => $data['email'], 'ip' => $request->ip()]);

            return back()->withErrors(['email' => 'Correo o contraseña incorrectos.'])->onlyInput('email');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    /** Entra con el correo o, si el usuario es un caficultor, con la cédula de su productor. */
    private function attempt(string $identifier, string $password, bool $remember): bool
    {
        $identifier = trim($identifier);
        if (str_contains($identifier, '@')) {
            return Auth::attempt(['email' => $identifier, 'password' => $password, 'active' => true], $remember);
        }
        $digits = preg_replace('/\D/', '', $identifier);
        if ($digits === '') {
            return false;
        }
        $emails = User::where('role', 'caficultor')->where('active', true)
            ->whereHas('producer', fn ($q) => $q->where('document', $identifier)->orWhere('document', $digits))
            ->pluck('email');
        foreach ($emails as $email) {
            if (Auth::attempt(['email' => $email, 'password' => $password, 'active' => true], $remember)) {
                return true;
            }
        }

        return false;
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function passwordFields(): array
    {
        return [
            Form::field('current', 'Contraseña actual', 'password', 'required|current_password'),
            Form::field('password', 'Contraseña nueva (mínimo 8, con letras y números)', 'password', ['required', Password::min(8)->letters()->numbers(), 'confirmed']),
            Form::field('password_confirmation', 'Repita la contraseña nueva', 'password', 'required'),
        ];
    }

    public function password()
    {
        return Form::view('Cambiar contraseña', $this->passwordFields(), null, route('password.update'), 'PUT', route('home'));
    }

    public function updatePassword(Request $request)
    {
        $data = Form::validate($request, $this->passwordFields());
        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('home')->with('ok', 'Contraseña actualizada.');
    }
}
