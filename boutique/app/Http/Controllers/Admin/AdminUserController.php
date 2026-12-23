<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gestion des comptes d'administration (propriétaire uniquement).
 */
class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.admins.index', [
            'admins' => User::query()
                ->where('role', '!=', UserRole::Client->value)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.admins.form', [
            'adminUser' => new User([
                'is_active' => true,
                'role' => UserRole::Gestionnaire,
            ]),
        ]);
    }

    public function store(AdminUserRequest $request): RedirectResponse
    {
        $data = $request->userData();
        $data['password'] = $request->validated()['password'];

        $admin = User::query()->create($data);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Le compte administrateur de {$admin->name} a été créé.");
    }

    public function edit(User $adminUser): View
    {
        abort_unless($adminUser->role !== UserRole::Client, 404);

        return view('admin.admins.form', [
            'adminUser' => $adminUser,
        ]);
    }

    public function update(AdminUserRequest $request, User $adminUser): RedirectResponse
    {
        abort_unless($adminUser->role !== UserRole::Client, 404);

        $data = $request->userData();
        $newRole = UserRole::from($data['role']);

        if ($adminUser->is($request->user()) && ($newRole !== $adminUser->role || ! $data['is_active'])) {
            return back()->with('error', 'Vous ne pouvez pas changer votre propre rôle ni désactiver votre compte.');
        }

        if ($this->wouldRemoveLastOwner($adminUser, $newRole, $data['is_active'])) {
            return back()->with('error', 'Il doit rester au moins un propriétaire actif.');
        }

        $adminUser->update($data);

        $password = $request->validated()['password'] ?? null;

        if (filled($password)) {
            $adminUser->update(['password' => $password]);
        }

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Le compte de {$adminUser->name} a été mis à jour.");
    }

    /**
     * Active ou désactive un compte d'administration.
     */
    public function toggle(Request $request, User $adminUser): RedirectResponse
    {
        abort_unless($adminUser->role !== UserRole::Client, 404);

        if ($adminUser->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($this->wouldRemoveLastOwner($adminUser, $adminUser->role, ! $adminUser->is_active)) {
            return back()->with('error', 'Il doit rester au moins un propriétaire actif.');
        }

        $adminUser->update(['is_active' => ! $adminUser->is_active]);

        return back()->with(
            'success',
            $adminUser->is_active
                ? "Le compte de {$adminUser->name} est de nouveau actif."
                : "Le compte de {$adminUser->name} a été désactivé."
        );
    }

    /**
     * Vrai si la modification retirerait le dernier propriétaire actif.
     */
    private function wouldRemoveLastOwner(User $target, UserRole $newRole, bool $willBeActive): bool
    {
        if ($target->role !== UserRole::Proprietaire || ! $target->is_active) {
            return false;
        }

        if ($newRole === UserRole::Proprietaire && $willBeActive) {
            return false;
        }

        return ! User::query()
            ->where('role', UserRole::Proprietaire->value)
            ->where('is_active', true)
            ->whereKeyNot($target->id)
            ->exists();
    }
}
