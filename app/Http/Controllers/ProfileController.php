<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account. Same limits as DELETE /api/users/{user}:
     * an administrador never deletes their own account (so one always remains)
     * and nobody with reservations or loans goes, because the FKs cascade and
     * would erase that history.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'password' => 'Um administrador não pode apagar a sua própria conta.',
            ])->errorBag('userDeletion');
        }

        if (! $user->canBeDeleted()) {
            throw ValidationException::withMessages([
                'password' => 'Não é possível apagar uma conta com reservas ou empréstimos registados.',
            ])->errorBag('userDeletion');
        }

        Auth::logout();

        // personal_access_tokens is polymorphic (no FK), so tokens would outlive the user.
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
