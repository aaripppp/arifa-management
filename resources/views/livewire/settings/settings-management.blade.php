<div>
    <x-ui.page-heading title="Pengaturan" description="Kelola profil, keamanan, dan akun keluarga Arifa Management." />

    <div class="mb-6 grid gap-4 lg:grid-cols-[1.05fr_1fr]">
        <x-ui.card class="p-5">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-sm font-semibold text-emerald-800">AM</div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Arifa Management</h2>
                    <p class="mt-1 text-sm text-slate-500">Sistem operasional untuk Arifa Collection.</p>
                    <p class="mt-3 text-xs text-slate-500">Informasi toko dikelola sebagai identitas tetap aplikasi.</p>
                </div>
            </div>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Identitas Toko</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">Arifa Collection</p>
            <p class="mt-1 text-sm text-slate-500">Manajemen penjualan dan iklan keluarga.</p>
        </x-ui.card>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
        <x-ui.card class="p-5">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Profil Saya</h2>
                <p class="mt-1 text-sm text-slate-500">Informasi ini digunakan pada navigasi dan akses akun Anda.</p>
            </div>
            <form wire:submit="saveProfile" class="space-y-4">
                <x-ui.input id="profile-name" label="Nama" wire:model="profileName" error="profileName" required />
                <x-ui.input id="profile-username" label="Username" wire:model="profileUsername" error="profileUsername" required />
                <x-ui.input id="profile-email" label="Email" type="email" wire:model="profileEmail" error="profileEmail" required />
                <div class="flex justify-end">
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveProfile">
                        <span wire:loading.remove wire:target="saveProfile">Simpan Profil</span>
                        <span wire:loading wire:target="saveProfile">Menyimpan...</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="p-5">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Keamanan</h2>
                <p class="mt-1 text-sm text-slate-500">Ganti password akun yang sedang digunakan.</p>
            </div>
            <form wire:submit="changePassword" class="space-y-4">
                <div x-data="{ show: false }">
                    <x-ui.input id="current-password" label="Password saat ini" x-bind:type="show ? 'text' : 'password'" wire:model="currentPassword" error="currentPassword" required autocomplete="current-password" />
                    <button type="button" x-on:click="show = ! show" class="mt-1 text-xs font-medium text-emerald-700 hover:text-emerald-800" x-text="show ? 'Sembunyikan password' : 'Tampilkan password'"></button>
                </div>
                <div x-data="{ show: false }">
                    <x-ui.input id="new-password" label="Password baru" x-bind:type="show ? 'text' : 'password'" wire:model="newPassword" error="newPassword" required autocomplete="new-password" />
                    <button type="button" x-on:click="show = ! show" class="mt-1 text-xs font-medium text-emerald-700 hover:text-emerald-800" x-text="show ? 'Sembunyikan password' : 'Tampilkan password'"></button>
                </div>
                <x-ui.input id="new-password-confirmation" label="Konfirmasi password baru" type="password" wire:model="newPasswordConfirmation" error="newPasswordConfirmation" required autocomplete="new-password" />
                <div class="flex justify-end">
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="changePassword">
                        <span wire:loading.remove wire:target="changePassword">Ganti Password</span>
                        <span wire:loading wire:target="changePassword">Menyimpan...</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <x-ui.card class="mt-6 overflow-hidden">
        <div class="flex flex-col justify-between gap-4 border-b border-stone-200 p-5 sm:flex-row sm:items-end">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Manajemen Akun</h2>
                <p class="mt-1 text-sm text-slate-500">Kelola akun keluarga dengan akses yang sama.</p>
            </div>
            <x-ui.button type="button" x-on:click="$wire.openCreateAccountModal()">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah Akun
            </x-ui.button>
        </div>
        <div class="border-b border-stone-200 p-4">
            <div class="grid gap-3 sm:grid-cols-[1fr_220px_auto]">
                <x-ui.input id="search-account" wire:model.live.debounce.300ms="searchAccount" placeholder="Cari nama atau username" aria-label="Cari nama atau username" />
                <x-ui.select id="account-status-filter" wire:model.live="statusFilter" aria-label="Filter status akun">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </x-ui.select>
                <x-ui.button type="button" variant="secondary" wire:click="resetFilters">Reset</x-ui.button>
            </div>
            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">{{ $accounts->total() }} akun ditemukan</p>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Per halaman</span>
                    <x-ui.select compact wire:model.live="perPage" aria-label="Jumlah akun per halaman">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </x-ui.select>
                </div>
            </div>
        </div>

        @if ($accounts->isEmpty())
            <x-ui.empty-state title="Belum ada akun" description="Tambahkan akun keluarga untuk memberikan akses ke aplikasi." />
        @else
            <x-ui.table>
                <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3 text-center">No</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal Dibuat</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @foreach ($accounts as $account)
                        <tr wire:key="account-{{ $account->id }}" class="align-middle hover:bg-stone-50/70">
                            <td class="px-4 py-3 text-center text-slate-500">{{ ($accounts->currentPage() - 1) * $accounts->perPage() + $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $account->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $account->username }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $account->email }}</td>
                            <td class="px-4 py-3">
                                <x-ui.status-badge :status="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.status-badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $account->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-nowrap justify-end gap-1">
                                    <x-ui.icon-button label="Edit akun" x-on:click="$wire.editAccount({{ $account->id }})">
                                        <x-ui.icon name="pencil" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                    @if ($account->id !== auth()->id())
                                        <label class="inline-flex cursor-pointer items-center" title="{{ $account->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                            <input
                                                type="checkbox"
                                                class="peer sr-only"
                                                @checked($account->is_active)
                                                x-on:change="const checkbox = $event.target; $dispatch('confirm', { title: checkbox.checked ? 'Aktifkan akun?' : 'Nonaktifkan akun?', message: checkbox.checked ? 'Akun dapat kembali masuk ke aplikasi.' : 'Sesi akun akan diakhiri dan aksesnya dicabut.', action: () => $wire.toggleAccountStatus({{ $account->id }}, checkbox.checked), cancelAction: () => { checkbox.checked = ! checkbox.checked } })"
                                                aria-label="{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $account->name }}"
                                            >
                                            <span class="relative h-6 w-11 rounded-full bg-stone-300 transition peer-checked:bg-emerald-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-600/20 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></span>
                                        </label>
                                    @endif
                                    <x-ui.icon-button label="Reset password" x-on:click="$wire.openResetPasswordModal({{ $account->id }})">
                                        <x-ui.icon name="key-round" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
            <x-ui.pagination :paginator="$accounts" />
        @endif
    </x-ui.card>

    <x-ui.modal name="account-form">
        <form wire:submit="saveAccount">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $editingAccountId ? 'Edit Akun' : 'Tambah Akun' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $editingAccountId ? 'Perbarui data identitas akun.' : 'Buat akun keluarga tanpa registrasi publik.' }}</p>
                </div>
                <button type="button" x-on:click="$dispatch('close-account-form')" class="text-slate-400 hover:text-slate-700" aria-label="Tutup form"><x-ui.icon name="x" class="h-5 w-5" /></button>
            </div>
            <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                <x-ui.input id="account-name" label="Nama" wire:model="accountName" error="accountName" required />
                <x-ui.input id="account-username" label="Username" wire:model="accountUsername" error="accountUsername" required />
                <div class="sm:col-span-2"><x-ui.input id="account-email" label="Email" type="email" wire:model="accountEmail" error="accountEmail" required /></div>
                @if (! $editingAccountId)
                    <div x-data="{ show: false }">
                        <x-ui.input id="account-password" label="Password" x-bind:type="show ? 'text' : 'password'" wire:model="accountPassword" error="accountPassword" required autocomplete="new-password" />
                        <button type="button" x-on:click="show = ! show" class="mt-1 text-xs font-medium text-emerald-700" x-text="show ? 'Sembunyikan password' : 'Tampilkan password'"></button>
                    </div>
                    <x-ui.input id="account-password-confirmation" label="Konfirmasi password" type="password" wire:model="accountPasswordConfirmation" error="accountPasswordConfirmation" required autocomplete="new-password" />
                    <div class="sm:col-span-2"><x-ui.toggle wire:model="accountIsActive" label="Akun aktif" /></div>
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-account-form')">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveAccount">
                    <span wire:loading.remove wire:target="saveAccount">Simpan</span>
                    <span wire:loading wire:target="saveAccount">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="reset-password">
        <form wire:submit="resetAccountPassword">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Reset Password Akun</h2>
                <p class="mt-1 text-sm text-slate-500">Konfirmasi dengan password Anda untuk mengubah password akun lain.</p>
            </div>
            <div class="space-y-4 px-5 py-5">
                <div x-data="{ show: false }">
                    <x-ui.input id="reset-current-password" label="Password Anda" x-bind:type="show ? 'text' : 'password'" wire:model="resetCurrentPassword" error="resetCurrentPassword" required autocomplete="current-password" />
                    <button type="button" x-on:click="show = ! show" class="mt-1 text-xs font-medium text-emerald-700" x-text="show ? 'Sembunyikan password' : 'Tampilkan password'"></button>
                </div>
                <x-ui.input id="reset-password-value" label="Password baru" type="password" wire:model="resetPassword" error="resetPassword" required autocomplete="new-password" />
                <x-ui.input id="reset-password-confirmation" label="Konfirmasi password baru" type="password" wire:model="resetPasswordConfirmation" error="resetPasswordConfirmation" required autocomplete="new-password" />
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-reset-password')">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="resetAccountPassword">
                    <span wire:loading.remove wire:target="resetAccountPassword">Reset Password</span>
                    <span wire:loading wire:target="resetAccountPassword">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
