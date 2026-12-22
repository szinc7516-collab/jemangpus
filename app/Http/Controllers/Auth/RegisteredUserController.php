<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users')->whereNull('deleted_at'),
                'ends_with:@student.bakrie.ac.id', // Batasan domain email mahasiswa Universitas Bakrie
            ],
            'nim_nip' => ['required', 'string', 'max:30', Rule::unique('users')->whereNull('deleted_at')],
            'organisasi_unit' => ['required', 'string', 'max:150'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.ends_with' => 'Pendaftaran wajib menggunakan email mahasiswa Universitas Bakrie (@student.bakrie.ac.id).',
            'nim_nip.required' => 'NIM wajib diisi.',
            'nim_nip.unique' => 'NIM sudah terdaftar.',
            'organisasi_unit.required' => 'Program Studi / Organisasi / Unit wajib diisi.',
            'no_hp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_hp.regex' => 'Format nomor HP / WhatsApp tidak valid.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nim_nip' => $validated['nim_nip'],
            'organisasi_unit' => $validated['organisasi_unit'],
            'no_hp' => $validated['no_hp'],
            'password' => Hash::make($validated['password']),
            'role' => 'mahasiswa', // Pastikan role otomatis diset sebagai mahasiswa
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
