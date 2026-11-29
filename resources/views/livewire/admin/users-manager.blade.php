<div class="max-w-6xl mx-auto space-y-5">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="font-mono text-[10px] font-bold text-[#7C3AED] uppercase tracking-widest">
                ADMINISTRATION // ACCESS CONTROL
            </div>
            <h1 class="font-display text-3xl tracking-wide uppercase text-[#0A090D]">
                CASHIER &amp; USER DIRECTORY
            </h1>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="btn-solid !py-2.5 !px-4 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[4px_4px_0_#0A090D]"
        >
            + ADD OPERATOR / ADMIN
        </button>
    </div>

    <!-- Feedback / Error Banners -->
    @if ($feedbackMessage)
        <div class="p-3 bg-[#ECFDF5] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] flex items-center justify-between font-mono text-xs text-[#065F46]">
            <span><strong>OK:</strong> {{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="font-bold">[✕]</button>
        </div>
    @endif

    @if ($errorMessage && !$showUserModal)
        <div class="p-3 bg-[#FFF2F2] border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D] flex items-center justify-between font-mono text-xs text-red-700">
            <span><strong>ALERT:</strong> {{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="font-bold">[✕]</button>
        </div>
    @endif

    <!-- Stats Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 font-mono">
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">TOTAL ACCOUNTS</div>
            <div class="font-display text-2xl text-[#0A090D] mt-1">{{ $this->stats['total'] }}</div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">ACTIVE CASHIERS</div>
            <div class="font-display text-2xl text-[#7C3AED] mt-1">{{ $this->stats['cashiers'] }}</div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">ACTIVE ADMINS</div>
            <div class="font-display text-2xl text-[#0A090D] mt-1">{{ $this->stats['admins'] }}</div>
        </div>
        <div class="p-3.5 bg-white border-2 border-[#0A090D] shadow-[3px_3px_0_#0A090D]">
            <div class="text-[10px] text-[#8C849B] font-bold">DEACTIVATED</div>
            <div class="font-display text-2xl text-red-600 mt-1">{{ $this->stats['inactive'] }}</div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="p-3 bg-white border-2 border-[#0A090D] shadow-[4px_4px_0_#0A090D] flex flex-col sm:flex-row gap-3 font-mono text-xs">
        <input
            type="text"
            wire:model.live.debounce.250ms="search"
            placeholder="Search name, username, or email..."
            class="input-brutal flex-1 !py-2 text-xs font-bold"
        >
        <select wire:model.live="roleFilter" class="input-brutal !py-2 text-xs font-bold sm:w-40">
            <option value="all">ALL ROLES</option>
            <option value="cashier">CASHIER</option>
            <option value="admin">ADMIN</option>
        </select>
        <select wire:model.live="statusFilter" class="input-brutal !py-2 text-xs font-bold sm:w-40">
            <option value="all">ALL STATUS</option>
            <option value="active">ACTIVE ONLY</option>
            <option value="inactive">INACTIVE ONLY</option>
        </select>
    </div>

    <!-- Users Directory Table -->
    <div class="bg-white border-2 border-[#0A090D] shadow-[6px_6px_0_#0A090D] overflow-hidden">
        <div class="title-bar !py-2.5 !px-4">
            <span>OPERATOR ROSTER ({{ $this->users->count() }})</span>
            <span class="badge-lilac !text-[9px] !py-0.5 !px-2">RBAC ACTIVE</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-mono text-xs">
                <thead>
                    <tr class="bg-[#F4F1FA] border-b-2 border-[#0A090D] text-[10px] text-[#8C849B] uppercase">
                        <th class="p-3">Operator</th>
                        <th class="p-3">Role</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Shifts / Orders</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#0A090D]/15">
                    @forelse ($this->users as $user)
                        <tr class="hover:bg-[#F4F1FA]/60">
                            <td class="p-3">
                                <div class="font-bold text-[#0A090D] text-sm font-body">
                                    {{ $user->name }}
                                    @if ($user->id === auth()->id())
                                        <span class="badge-purple !text-[8px] !py-0 !px-1.5 ml-1">YOU</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[#7C3AED] font-bold">{{ '@' . $user->username }}</div>
                                <div class="text-[10px] text-[#8C849B]">{{ $user->email }}</div>
                            </td>
                            <td class="p-3">
                                @if ($user->isAdmin())
                                    <span class="badge-dark !text-[9px] !py-0.5 !px-2">ADMIN</span>
                                @else
                                    <span class="badge-lilac !text-[9px] !py-0.5 !px-2">CASHIER</span>
                                @endif
                            </td>
                            <td class="p-3">
                                @if ($user->is_active)
                                    <span class="badge-green !text-[9px] !py-0.5 !px-2">ACTIVE</span>
                                @else
                                    <span class="badge-red !text-[9px] !py-0.5 !px-2">INACTIVE</span>
                                @endif
                            </td>
                            <td class="p-3 text-[11px]">
                                <div><strong>{{ $user->cash_registers_count }}</strong> shifts</div>
                                <div class="text-[#8C849B]"><strong>{{ $user->orders_count }}</strong> orders</div>
                            </td>
                            <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="openEditModal({{ $user->id }})"
                                    class="px-2.5 py-1 bg-white hover:bg-[#DDD6FE] text-[#0A090D] border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px]"
                                >
                                    EDIT
                                </button>
                                @if ($user->id !== auth()->id())
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $user->id }})"
                                        class="px-2.5 py-1 border border-[#0A090D] shadow-[2px_2px_0_#0A090D] font-bold text-[10px] {{ $user->is_active ? 'bg-[#FFF2F2] hover:bg-[#FF5C5C] text-[#0A090D]' : 'bg-[#ECFDF5] hover:bg-[#4EE085] text-[#0A090D]' }}"
                                    >
                                        {{ $user->is_active ? 'DEACTIVATE' : 'ACTIVATE' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-[#8C849B]">
                                Tidak ada akun operator yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create / Edit User Modal -->
    @if ($showUserModal)
        <div wire:key="modal-admin-user" class="fixed inset-0 z-50 bg-[#0A090D]/85 flex items-center justify-center p-4">
            <div class="w-full max-w-lg bg-white border-2 border-[#0A090D] shadow-[8px_8px_0_#0A090D] overflow-hidden flex flex-col max-h-[92vh]">
                <div class="title-bar !py-2.5 !px-4 flex-shrink-0">
                    <span>{{ $editingUserId ? 'EDIT OPERATOR // #' . $editingUserId : 'NEW OPERATOR // REGISTER' }}</span>
                    <button type="button" wire:click="closeModal" class="text-white hover:text-[#C06BF0] font-bold">[✕]</button>
                </div>

                <form wire:submit="saveUser" class="p-5 overflow-y-auto space-y-3.5 font-mono text-xs">
                    @if ($errorMessage)
                        <div class="p-2.5 bg-[#FFF2F2] border-2 border-[#0A090D] text-red-700 text-[11px] font-bold">
                            ALERT: {{ $errorMessage }}
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">FULL NAME *</label>
                            <input type="text" wire:model="name" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('name') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">USERNAME *</label>
                            <input type="text" wire:model="username" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('username') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">EMAIL *</label>
                            <input type="email" wire:model="email" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('email') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">ROLE *</label>
                            <select wire:model="role" class="input-brutal w-full !py-2 text-xs font-bold">
                                <option value="cashier">CASHIER (POS ONLY)</option>
                                <option value="admin">ADMIN (FULL ACCESS)</option>
                            </select>
                            @error('role') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">
                                {{ $editingUserId ? 'NEW PASSWORD (OPTIONAL)' : 'PASSWORD *' }}
                            </label>
                            <input type="password" wire:model="password" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('password') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-[#8C849B] mb-1">POS PIN (4-6 DIGITS, OPT)</label>
                            <input type="password" wire:model="pin_code" inputmode="numeric" maxlength="6" class="input-brutal w-full !py-2 text-xs font-bold">
                            @error('pin_code') <span class="text-red-600 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold">
                            <input type="checkbox" wire:model="is_active" class="checkbox-custom">
                            <span>Account is active (allowed to sign in)</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t-2 border-[#0A090D] flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeModal" class="btn-outline !py-2 !px-4 text-xs font-bold">
                            BATAL
                        </button>
                        <button type="submit" class="btn-solid !py-2 !px-4 text-xs !bg-[#7C3AED] hover:!bg-[#5B1AA0] text-white shadow-[3px_3px_0_#0A090D]">
                            {{ $editingUserId ? 'SIMPAN PERUBAHAN' : 'BUAT AKUN' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
