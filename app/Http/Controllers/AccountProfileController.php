<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Only self-service profile updates; never modifies permissions, wallets or game state. */
final class AccountProfileController
{
    public function edit(Request $request)
    {
        $this->allow($request);
        return view('account-profile', ['account' => $request->user()]);
    }

    public function updateInfo(Request $request)
    {
        $this->allow($request);
        $user = $request->user();
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profile_current_password' => ['required', 'string'],
        ]);
        if (! Hash::check($data['profile_current_password'], $user->password)) {
            throw ValidationException::withMessages(['profile_current_password' => 'Current password is incorrect.']);
        }

        $first = trim($data['first_name']);
        $last = trim($data['last_name'] ?? '');
        if ($first === '') {
            throw ValidationException::withMessages(['first_name' => 'Please enter your first name.']);
        }
        $user->name = trim($first . ' ' . $last);
        $user->email = strtolower(trim($data['email']));
        // Supports older local databases that do not yet have split-name columns.
        if (Schema::hasColumn('users', 'first_name')) $user->first_name = $first;
        if (Schema::hasColumn('users', 'last_name')) $user->last_name = $last !== '' ? $last : null;
        $user->save();

        return redirect()->route('account.profile')->with('profile_updated', 'Account information updated.');
    }

    public function updatePassword(Request $request)
    {
        $this->allow($request);
        $data = $request->validate([
            'password_current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:password_current_password'],
        ]);
        $user = $request->user();
        if (! Hash::check($data['password_current_password'], $user->password)) {
            throw ValidationException::withMessages(['password_current_password' => 'Current password is incorrect.']);
        }
        // User model has a 'hashed' cast; never store plaintext passwords.
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();
        $request->session()->regenerate();
        return redirect()->route('account.profile')->with('password_updated', 'Password changed successfully.');
    }

    private function allow(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'player'], true), 403);
    }
}
