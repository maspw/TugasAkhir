<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        $users = User::where('tenant_id', $tenantId)
            ->orderByDesc('is_active')
            ->orderBy('username')
            ->get();

        return view('master.users.index', [
            'users'         => $users,
            'currentUserId' => auth()->id(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['sometimes', 'boolean'],
        ], $this->messages());

        // tenant_id selalu diambil dari sesi admin, tidak pernah dari request.
        User::create([
            'tenant_id' => auth()->user()->tenant_id,
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('master.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureTenantOwns($user);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['sometimes', 'boolean'],
        ], $this->messages());

        $role = $validated['role'];
        $isActive = $request->boolean('is_active', $user->is_active);

        $losesAdminAccess = $user->role === User::ROLE_ADMIN
            && $user->is_active
            && ($role !== User::ROLE_ADMIN || ! $isActive);

        if ($losesAdminAccess && ! $this->hasOtherActiveAdmin($user)) {
            throw ValidationException::withMessages([
                $role !== User::ROLE_ADMIN ? 'role' : 'is_active'
                    => 'Tenant harus memiliki minimal satu admin aktif. Role/status admin terakhir tidak dapat diubah.',
            ]);
        }

        $payload = [
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $role,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('master.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureTenantOwns($user);

        if ((int) $user->user_id === (int) auth()->id()) {
            return redirect()
                ->route('master.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === User::ROLE_ADMIN && $user->is_active && ! $this->hasOtherActiveAdmin($user)) {
            return redirect()
                ->route('master.users.index')
                ->with('error', 'Admin terakhir pada tenant ini tidak dapat dihapus.');
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return redirect()
                ->route('master.users.index')
                ->with('error', 'Pengguna memiliki riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan akun ini sebagai gantinya.');
        }

        return redirect()
            ->route('master.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Route model binding sudah dibatasi tenant scope; pengecekan ini adalah lapisan kedua.
     */
    private function ensureTenantOwns(User $user): void
    {
        abort_if((int) $user->tenant_id !== (int) auth()->user()->tenant_id, 403);
    }

    private function hasOtherActiveAdmin(User $user): bool
    {
        return User::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->where('user_id', '!=', $user->user_id)
            ->exists();
    }

    private function messages(): array
    {
        return [
            'username.required' => 'Nama pengguna wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah digunakan pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min'      => 'Kata sandi minimal 6 karakter.',
            'role.required'     => 'Role wajib dipilih.',
            'role.in'           => 'Role tidak valid. Pilih admin, staff_aset, teknisi, atau pimpinan.',
        ];
    }
}
