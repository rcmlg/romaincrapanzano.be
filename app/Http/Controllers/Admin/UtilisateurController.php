<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UtilisateurController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Utilisateurs', [
            'utilisateurs' => User::with('roles')->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id,
                'nom' => $u->name,
                'email' => $u->email,
                'role' => $u->roles->first()?->name,
                'cree_le' => $u->created_at?->toDateString(),
            ]),
            'roles' => array_keys(RolesSeeder::ROLES),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(RolesSeeder::ROLES))],
        ]);

        $user = User::create([
            'name' => $v['nom'],
            'email' => $v['email'],
            'password' => Hash::make(Str::random(40)),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($v['role']);

        Password::sendResetLink(['email' => $user->email]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Compte créé : {$user->email} a reçu un lien pour choisir son mot de passe."]);

        return back();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $v = $request->validate(['role' => ['required', Rule::in(array_keys(RolesSeeder::ROLES))]]);

        if ($user->is($request->user()) && $v['role'] !== 'admin') {
            return back()->withErrors(['role' => 'Tu ne peux pas retirer ton propre rôle admin.']);
        }

        $user->syncRoles([$v['role']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle mis à jour.']);

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Impossible de supprimer ton propre compte ici.');

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Compte supprimé.']);

        return back();
    }
}
