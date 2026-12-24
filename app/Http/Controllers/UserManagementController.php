<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        $users = User::with('room')
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_PETUGAS])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'title' => 'Management User',
            'users' => $users,
            'rooms' => Room::orderBy('code')->get(),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'room_id' => $user->room_id,
            'is_active' => $user->is_active,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('addUser', [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:50'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_PETUGAS])],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ], [
            'name.required' => 'Nama User harus diisi!',
            'name.min' => 'Nama User terlalu pendek!',
            'username.required' => 'Username harus diisi!',
            'username.unique' => 'Username sudah digunakan!',
            'password.required' => 'Password harus diisi!',
            'password.min' => 'Password minimal 6 karakter!',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'room_id' => $validated['role'] === User::ROLE_PETUGAS ? ($validated['room_id'] ?? null) : null,
            'is_active' => true,
        ]);

        return redirect()->route('users.index')->with('swal', [
            'title' => 'Good job!',
            'text' => 'Data User berhasil ditambahkan!',
            'icon' => 'success',
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validateWithBag('editUser', [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:50'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_PETUGAS])],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'room_id' => $validated['role'] === User::ROLE_PETUGAS ? ($validated['room_id'] ?? null) : null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('swal', [
            'title' => 'Good job!',
            'text' => 'Data User berhasil diubah!',
            'icon' => 'success',
        ]);
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')->with('swal', [
                'title' => 'Upsss!',
                'text' => 'Tidak dapat menonaktifkan akun Anda sendiri.',
                'icon' => 'error',
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $msg = $user->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.';

        return redirect()->route('users.index')->with('swal', [
            'title' => 'Good job!',
            'text' => $msg,
            'icon' => 'success',
        ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')->with('swal', [
                'title' => 'Upsss!',
                'text' => 'Tidak dapat menghapus akun Anda sendiri.',
                'icon' => 'error',
            ]);
        }

        $user->delete();

        return redirect()->route('users.index')->with('swal', [
            'title' => 'Terhapus!',
            'text' => 'Data User berhasil dihapus.',
            'icon' => 'success',
        ]);
    }
}
