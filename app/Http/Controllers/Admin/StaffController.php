<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff', ['staff' => User::whereNotNull('role')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:254|unique:users', 'role' => ['required', Rule::in(User::ROLES)], 'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()]]);
        DB::transaction(function () use ($request, $data): void {
            $user = new User(collect($data)->only(['name', 'email', 'password'])->all());
            $user->email = Str::lower($user->email);
            $user->role = $data['role'];
            $user->is_active = true;
            $user->save();
            AdminActivity::record($request->user(), $user, 'Created staff account');
        });

        return back()->with('success', 'Staff account created. Share the initial password securely; the staff member can change it in My account.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(User::ROLES)], 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($request, $user, $data): void {
            $owners = User::where('role', 'owner')->where('is_active', true)->lockForUpdate()->get();
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($target->id === $request->user()->id && ($data['role'] !== 'owner' || ! $data['is_active'])) {
                throw ValidationException::withMessages(['role' => 'You cannot remove your own owner access.']);
            }
            if ($target->role === 'owner' && $target->is_active && $owners->count() <= 1 && ($data['role'] !== 'owner' || ! $data['is_active'])) {
                throw ValidationException::withMessages(['role' => 'The college must retain an active owner.']);
            }
            $target->role = $data['role'];
            $target->is_active = (bool) $data['is_active'];
            $target->save();
            AdminActivity::record($request->user(), $target, 'Updated staff access');
        });

        return back()->with('success', 'Staff access updated.');
    }
}
