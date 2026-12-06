<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class PasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        // password is deliberately outside $fillable, so force the assignment as
        // ResetPasswordController does. The 'hashed' cast handles hashing.
        $request->user()->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        // Laravel fires no event for a password change, only for a reset.
        Log::notice('auth.password_changed', [
            'user_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Password updated.');
    }
}
