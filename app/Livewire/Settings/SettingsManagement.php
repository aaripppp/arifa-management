<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SettingsManagement extends Component
{
    use WithPagination;

    public string $profileName = '';

    public string $profileUsername = '';

    public string $profileEmail = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public string $searchAccount = '';

    public string $statusFilter = '';

    public int $perPage = 10;

    public ?int $editingAccountId = null;

    public string $accountName = '';

    public string $accountUsername = '';

    public string $accountEmail = '';

    public bool $accountIsActive = true;

    public string $accountPassword = '';

    public string $accountPasswordConfirmation = '';

    public ?int $resetAccountId = null;

    public string $resetPassword = '';

    public string $resetPasswordConfirmation = '';

    public string $resetCurrentPassword = '';

    public function mount(): void
    {
        $this->loadProfile();
    }

    public function render(): View
    {
        return view('livewire.settings.settings-management', [
            'accounts' => $this->accountsQuery()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($this->perPage),
        ])->layout('components.layouts.app', ['title' => 'Pengaturan']);
    }

    public function saveProfile(): void
    {
        $user = $this->authorizeActiveUser();
        $this->profileUsername = Str::lower(trim($this->profileUsername));

        $validated = $this->validate([
            'profileName' => ['required', 'string', 'max:255'],
            'profileUsername' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9][a-z0-9._-]*$/',
                Rule::unique('users', 'username')->ignore($user),
            ],
            'profileEmail' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
        ], $this->profileMessages());

        $user->update([
            'name' => $validated['profileName'],
            'username' => $validated['profileUsername'],
            'email' => $validated['profileEmail'],
        ]);
        $this->loadProfile();
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Profil berhasil diperbarui.');
    }

    public function changePassword(): void
    {
        $user = $this->authorizeActiveUser();

        $validated = $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string'],
        ], [
            'currentPassword.required' => 'Password saat ini wajib diisi.',
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru minimal 8 karakter.',
            'newPassword.same' => 'Konfirmasi password baru tidak cocok.',
            'newPasswordConfirmation.required' => 'Konfirmasi password baru wajib diisi.',
        ]);

        if (! Hash::check($validated['currentPassword'], $user->password)) {
            $this->addError('currentPassword', 'Password saat ini salah.');

            return;
        }

        $user->forceFill([
            'password' => Hash::make($validated['newPassword']),
            'remember_token' => Str::random(60),
        ])->save();
        $this->invalidateOtherUserSessions($user->id);
        session()->regenerate();
        $this->resetPasswordFields();
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Password berhasil diubah.');
    }

    public function openCreateAccountModal(): void
    {
        $this->authorizeActiveUser();
        $this->resetAccountForm();
        $this->dispatch('open-account-form');
    }

    public function editAccount(int $accountId): void
    {
        $this->authorizeActiveUser();
        $account = User::findOrFail($accountId);

        $this->editingAccountId = $account->id;
        $this->accountName = $account->name;
        $this->accountUsername = $account->username;
        $this->accountEmail = $account->email;
        $this->accountIsActive = $account->is_active;
        $this->resetValidation();
        $this->dispatch('open-account-form');
    }

    public function saveAccount(): void
    {
        $this->authorizeActiveUser();
        $this->accountUsername = Str::lower(trim($this->accountUsername));

        $rules = [
            'accountName' => ['required', 'string', 'max:255'],
            'accountUsername' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9][a-z0-9._-]*$/',
                Rule::unique('users', 'username')->ignore($this->editingAccountId),
            ],
            'accountEmail' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingAccountId),
            ],
        ];

        if ($this->editingAccountId === null) {
            $rules['accountPassword'] = ['required', 'string', 'min:8', 'same:accountPasswordConfirmation'];
            $rules['accountPasswordConfirmation'] = ['required', 'string'];
        }

        $validated = $this->validate($rules, $this->accountMessages());
        $attributes = [
            'name' => $validated['accountName'],
            'username' => $validated['accountUsername'],
            'email' => $validated['accountEmail'],
        ];

        if ($this->editingAccountId === null) {
            $attributes['password'] = Hash::make($validated['accountPassword']);
            $attributes['is_active'] = $this->accountIsActive;
            User::create($attributes);
            $message = 'Akun berhasil ditambahkan.';
        } else {
            User::findOrFail($this->editingAccountId)->update($attributes);
            $message = 'Akun berhasil diperbarui.';
        }

        $this->dispatch('close-account-form');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: $message);
        $this->resetAccountForm();
        $this->resetPage();
    }

    public function openResetPasswordModal(int $accountId): void
    {
        $user = $this->authorizeActiveUser();

        if ($accountId === $user->id) {
            $this->dispatch('toast', type: 'warning', title: 'Tindakan tidak tersedia', message: 'Gunakan bagian Keamanan untuk mengganti password sendiri.');

            return;
        }

        User::findOrFail($accountId);
        $this->resetAccountId = $accountId;
        $this->resetPassword = '';
        $this->resetPasswordConfirmation = '';
        $this->resetCurrentPassword = '';
        $this->resetValidation();
        $this->dispatch('open-reset-password');
    }

    public function resetAccountPassword(): void
    {
        $user = $this->authorizeActiveUser();
        $target = User::findOrFail($this->resetAccountId);

        if ($target->id === $user->id) {
            $this->addError('resetPassword', 'Password sendiri diubah melalui bagian Keamanan.');

            return;
        }

        $validated = $this->validate([
            'resetPassword' => ['required', 'string', 'min:8', 'same:resetPasswordConfirmation'],
            'resetPasswordConfirmation' => ['required', 'string'],
            'resetCurrentPassword' => ['required', 'string'],
        ], [
            'resetPassword.required' => 'Password baru wajib diisi.',
            'resetPassword.min' => 'Password baru minimal 8 karakter.',
            'resetPassword.same' => 'Konfirmasi password baru tidak cocok.',
            'resetPasswordConfirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'resetCurrentPassword.required' => 'Password Anda wajib diisi sebagai konfirmasi keamanan.',
        ]);

        if (! Hash::check($validated['resetCurrentPassword'], $user->password)) {
            $this->addError('resetCurrentPassword', 'Password Anda salah.');

            return;
        }

        DB::transaction(function () use ($target, $validated): void {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->id);
            $lockedTarget->forceFill([
                'password' => Hash::make($validated['resetPassword']),
                'remember_token' => Str::random(60),
            ])->save();

            $this->invalidateUserSessions($lockedTarget->id);
        });

        $this->resetResetPasswordFields();
        $this->dispatch('close-reset-password');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Password akun berhasil direset.');
    }

    public function toggleAccountStatus(int $accountId, bool $isActive): void
    {
        $user = $this->authorizeActiveUser();
        $target = User::findOrFail($accountId);

        if ($target->id === $user->id) {
            $this->dispatch('toast', type: 'warning', title: 'Tindakan tidak tersedia', message: 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        $changed = DB::transaction(function () use ($target, $isActive): bool {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->id);

            if (! $isActive && $lockedTarget->is_active && User::query()->where('is_active', true)->lockForUpdate()->count() <= 1) {
                return false;
            }

            $lockedTarget->update(['is_active' => $isActive]);

            if (! $isActive) {
                $this->invalidateUserSessions($lockedTarget->id);
            }

            return true;
        });

        if (! $changed) {
            $this->dispatch('toast', type: 'warning', title: 'Status tidak dapat diubah', message: 'Minimal satu akun harus tetap aktif.');

            return;
        }

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: $isActive ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }

    public function resetFilters(): void
    {
        $this->reset(['searchAccount', 'statusFilter']);
        $this->perPage = 10;
        $this->resetPage();
    }

    public function updated(string $propertyName): void
    {
        if (in_array($propertyName, ['searchAccount', 'statusFilter', 'perPage'], true)) {
            $this->resetPage();
        }

        if ($propertyName === 'perPage' && ! in_array($this->perPage, [10, 25, 50], true)) {
            $this->perPage = 10;
        }
    }

    private function accountsQuery(): Builder
    {
        return User::query()
            ->when($this->searchAccount !== '', function (Builder $query): void {
                $query->where(function (Builder $search): void {
                    $search->where('name', 'like', '%'.$this->searchAccount.'%')
                        ->orWhere('username', 'like', '%'.$this->searchAccount.'%');
                });
            })
            ->when($this->statusFilter !== '', function (Builder $query): void {
                $query->where('is_active', $this->statusFilter === 'active');
            });
    }

    private function authorizeActiveUser(): User
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);

        return Auth::user();
    }

    private function loadProfile(): void
    {
        $user = $this->authorizeActiveUser();
        $this->profileName = $user->name;
        $this->profileUsername = $user->username;
        $this->profileEmail = $user->email;
    }

    private function resetPasswordFields(): void
    {
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetValidation();
    }

    private function resetAccountForm(): void
    {
        $this->editingAccountId = null;
        $this->accountName = '';
        $this->accountUsername = '';
        $this->accountEmail = '';
        $this->accountIsActive = true;
        $this->accountPassword = '';
        $this->accountPasswordConfirmation = '';
        $this->resetValidation();
    }

    private function resetResetPasswordFields(): void
    {
        $this->resetAccountId = null;
        $this->resetPassword = '';
        $this->resetPasswordConfirmation = '';
        $this->resetCurrentPassword = '';
        $this->resetValidation();
    }

    private function invalidateUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $userId)->delete();
        }
    }

    private function invalidateOtherUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->where('id', '!=', session()->getId())
                ->delete();
        }
    }

    /**
     * @return array<string, string>
     */
    private function profileMessages(): array
    {
        return [
            'profileName.required' => 'Nama wajib diisi.',
            'profileUsername.required' => 'Username wajib diisi.',
            'profileUsername.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'profileUsername.unique' => 'Username tersebut sudah digunakan.',
            'profileEmail.required' => 'Email wajib diisi.',
            'profileEmail.email' => 'Email tidak valid.',
            'profileEmail.unique' => 'Email tersebut sudah digunakan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function accountMessages(): array
    {
        return [
            'accountName.required' => 'Nama wajib diisi.',
            'accountUsername.required' => 'Username wajib diisi.',
            'accountUsername.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'accountUsername.unique' => 'Username tersebut sudah digunakan.',
            'accountEmail.required' => 'Email wajib diisi.',
            'accountEmail.email' => 'Email tidak valid.',
            'accountEmail.unique' => 'Email tersebut sudah digunakan.',
            'accountPassword.required' => 'Password wajib diisi.',
            'accountPassword.min' => 'Password minimal 8 karakter.',
            'accountPassword.same' => 'Konfirmasi password tidak cocok.',
            'accountPasswordConfirmation.required' => 'Konfirmasi password wajib diisi.',
        ];
    }
}
