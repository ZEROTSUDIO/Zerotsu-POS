<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Admin // Cashier & User Management')]
class UsersManager extends Component
{
    public string $search = '';
    public string $roleFilter = 'all'; // all | admin | cashier
    public string $statusFilter = 'all'; // all | active | inactive

    public bool $showUserModal = false;
    public ?int $editingUserId = null;

    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $role = 'cashier';
    public bool $is_active = true;
    public string $password = '';
    public string $pin_code = '';

    public ?string $feedbackMessage = null;
    public ?string $errorMessage = null;

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingUserId = null;
        $this->name = '';
        $this->username = '';
        $this->email = '';
        $this->role = UserRole::CASHIER->value;
        $this->is_active = true;
        $this->password = '';
        $this->pin_code = '';
        $this->errorMessage = null;
        $this->showUserModal = true;
    }

    public function openEditModal(int $userId): void
    {
        $this->resetValidation();
        $user = User::findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->role = $user->role?->value ?? UserRole::CASHIER->value;
        $this->is_active = (bool) $user->is_active;
        $this->password = '';
        $this->pin_code = '';
        $this->errorMessage = null;
        $this->showUserModal = true;
    }

    public function closeModal(): void
    {
        $this->showUserModal = false;
        $this->editingUserId = null;
        $this->password = '';
        $this->pin_code = '';
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function saveUser(): void
    {
        $this->errorMessage = null;
        $isEditing = $this->editingUserId !== null;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'max:60',
                Rule::unique('users', 'username')->ignore($this->editingUserId),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'role' => ['required', Rule::in([UserRole::ADMIN->value, UserRole::CASHIER->value])],
            'is_active' => ['boolean'],
            'password' => [$isEditing ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'pin_code' => ['nullable', 'digits_between:4,6'],
        ]);

        if ($isEditing && $this->editingUserId === auth()->id()) {
            if (!$this->is_active) {
                $this->errorMessage = 'Tidak dapat menonaktifkan akun yang sedang Anda gunakan.';
                return;
            }
            if ($this->role !== UserRole::ADMIN->value) {
                $this->errorMessage = 'Tidak dapat menurunkan role Admin akun Anda sendiri.';
                return;
            }
        }

        $payload = [
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'is_active' => (bool) $this->is_active,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if (!empty($validated['pin_code'])) {
            $payload['pin_code'] = Hash::make($validated['pin_code']);
        }

        if ($isEditing) {
            $user = User::findOrFail($this->editingUserId);
            $user->update($payload);
            $this->feedbackMessage = "Akun [{$user->username}] berhasil diperbarui.";
        } else {
            $user = User::create($payload);
            $this->feedbackMessage = "Akun [{$user->username}] ({$user->role->label()}) berhasil dibuat.";
        }

        $this->closeModal();
        unset($this->users, $this->stats);
    }

    public function toggleActive(int $userId): void
    {
        $this->errorMessage = null;

        if ($userId === auth()->id()) {
            $this->errorMessage = 'Tidak dapat menonaktifkan akun Anda sendiri.';
            return;
        }

        $user = User::findOrFail($userId);
        $user->update(['is_active' => !$user->is_active]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->feedbackMessage = "Akun [{$user->username}] berhasil {$statusLabel}.";
        unset($this->users, $this->stats);
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total' => User::count(),
            'cashiers' => User::where('role', UserRole::CASHIER)->where('is_active', true)->count(),
            'admins' => User::where('role', UserRole::ADMIN)->where('is_active', true)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];
    }

    #[Computed]
    public function users()
    {
        $term = trim($this->search);

        return User::query()
            ->withCount(['cashRegisters', 'orders'])
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('username', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when($this->roleFilter !== 'all', fn ($q) => $q->where('role', $this->roleFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.users-manager');
    }
}
