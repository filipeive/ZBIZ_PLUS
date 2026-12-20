<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $roles = \App\Models\Role::query()
            ->when(!$request->user()?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'super_admin'))
            ->get();
        $tenant = $user->tenant?->load(['currentSubscription.plan', 'latestLicenseKey']);
        $subscription = $tenant?->activeSubscription() ?? $tenant?->currentSubscription;

        return view('profile.edit', [
            'user' => $user,
            'roles' => $roles,
            'tenant' => $tenant,
            'subscription' => $subscription,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|lowercase|email|max:255|unique:users,email,' . $user->id,
            'role_id'   => [
                'nullable',
                $user->isSuperAdmin()
                    ? \Illuminate\Validation\Rule::exists('roles', 'id')
                    : \Illuminate\Validation\Rule::exists('roles', 'id')->where(fn ($q) => $q->where('name', '!=', 'super_admin')),
            ],
            'is_active' => 'boolean',
        ]);

        // Verificar se o utilizador tentou alterar a própria função sem ser administrador
        if (array_key_exists('role_id', $validated) && $validated['role_id'] !== null && (int) $validated['role_id'] !== (int) $user->role_id) {
            if (!$user->isAdmin()) {
                return $this->error('profile.edit', 'Não tem permissão para alterar a sua função.');
            }
        } else {
            unset($validated['role_id']);
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $this->success('profile.edit', 'Perfil atualizado com sucesso!');
    }

    /**
     * Update the user's profile photo.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();

        // Deletar foto antiga se existir
        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        // Salvar nova foto
        $photoPath = $request->file('photo')->store('user-photos', 'public');
        $user->update(['photo_path' => $photoPath]);

        return $this->success('profile.edit', 'Foto de perfil atualizada com sucesso!');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return $this->success('profile.edit', 'Senha atualizada com sucesso!');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Evitar exclusão de admin (opcional)
        if ($user->hasRole('admin')) {
            return $this->error('profile.edit', 'Não é possível excluir contas de administrador.');
        }

        // Deletar foto de perfil se existir
        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        $userName = $user->name;
        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->success('/', "Conta de {$userName} excluída com sucesso!");
    }

    /**
     * C12: a vista profile.stats nunca existiu (erro 500); a rota mantém-se e leva ao perfil.
     */
    public function stats(): RedirectResponse
    {
        return Redirect::route('profile.edit');
    }

    /**
     * C12: a vista profile.show nunca existiu (erro 500); a rota mantém-se e leva ao perfil.
     */
    public function show(): RedirectResponse
    {
        return Redirect::route('profile.edit');
    }

    /**
     * C12: a vista profile.performance nunca existiu (erro 500); a rota mantém-se e leva ao perfil.
     */
    public function performance(): RedirectResponse
    {
        return Redirect::route('profile.edit');
    }
}