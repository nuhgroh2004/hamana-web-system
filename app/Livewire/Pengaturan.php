<?php

namespace App\Livewire;

use App\Http\Middleware\SetUserLocale;
use App\Models\Employee;
use App\Models\User;
use App\Services\Access\SaveUserAccessPermissionsService;
use App\Services\Employee\SyncEmployeeFromUserService;
use App\Services\Pengaturan\SaveUserLanguageService;
use App\Support\Modules;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Pengaturan extends Component
{
    public string $panel = 'bahasa';

    public string $language = 'ID';

    public bool $showUserForm = false;

    public ?int $editingUserId = null;

    public string $formNik = '';

    public string $formName = '';

    public string $formEmail = '';

    public string $formPassword = '';

    public string $formRole = 'karyawan';

    public string $formPosition = '';

    public string $userStatus = '';

    public ?int $selectedUserId = null;

    public string $userQuery = '';

    public string $roleFilter = 'all';

    public string $moduleQuery = '';

    /**
     * Draf hak akses pengguna terpilih. Direset saat pindah pengguna atau setelah disimpan.
     *
     * @var list<string>|null
     */
    public ?array $accessDraft = null;

    public string $newPassword = '';

    public string $passwordStatus = '';

    #[Locked]
    public ?int $passwordTargetUserId = null;

    #[Locked]
    public string $passwordTargetName = '';

    #[Locked]
    public string $passwordTargetNik = '';

    #[Locked]
    public bool $passwordTargetMissing = false;

    /**
     * Set the active settings panel from the URL.
     */
    public function mount(?string $panel = null): void
    {
        $panels = $this->panels();

        if ($panel === null) {
            $panel = $panels[0]['slug'] ?? null;
        }

        abort_unless($panel !== null && in_array($panel, array_column($panels, 'slug'), true), 403);

        $this->panel = $panel;
        $this->language = auth()->user()?->language ?: 'ID';

        if ($this->panel === 'hak-akses' && $this->selectedUserId === null) {
            $this->selectedUserId = User::query()
                ->where('role', 'karyawan')
                ->orderBy('name')
                ->value('id')
                ?? User::query()->orderBy('name')->value('id');
        }

        if ($this->panel === 'ubah-password') {
            $this->resolvePasswordTarget(trim((string) request()->query('nik', '')));
        }
    }

    /**
     * Simpan bahasa tampilan pada akun pengguna.
     */
    public function setBahasa(string $language): void
    {
        if (! in_array($language, SaveUserLanguageService::LANGUAGES, true)) {
            return;
        }

        app(SaveUserLanguageService::class)->handle(auth()->user(), $language);
        $this->language = $language;

        // Muat ulang halaman agar sidebar dan teks lain memakai bahasa baru.
        app()->setLocale(SetUserLocale::for($language));
        $this->redirectRoute('pengaturan.panel', ['panel' => 'bahasa'], navigate: true);
    }

    /**
     * Settings panels available to the current user.
     *
     * @return list<array{slug: string, name: string, icon: string}>
     */
    public function panels(): array
    {
        $user = auth()->user();

        $panels = [];

        foreach (Modules::settings() as $item) {
            $slug = $item['slug'] ?? null;

            if (! $slug || ! $user?->canAccess($slug)) {
                continue;
            }

            $panels[] = [
                'slug' => $slug,
                'name' => $item['label'],
                'icon' => $item['icon'] ?? 'gear',
            ];
        }

        return $panels;
    }

    /**
     * Open an empty user form.
     */
    public function openCreateForm(): void
    {
        $this->authorizeAdmin();
        $this->resetUserForm();
        $this->userStatus = '';
        $this->showUserForm = true;
    }

    /**
     * Open the user form pre-filled with an existing user.
     */
    public function openEditForm(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::findOrFail($userId);

        $this->resetUserForm();
        $this->userStatus = '';
        $this->editingUserId = $user->id;
        $this->formNik = $user->nik ?? '';
        $this->formName = $user->name;
        $this->formEmail = $user->email;
        $this->formRole = $user->role;
        $this->formPosition = $user->position ?? '';
        $this->showUserForm = true;
    }

    /**
     * Close and clear the user form.
     */
    public function cancelUserForm(): void
    {
        $this->showUserForm = false;
        $this->resetUserForm();
    }

    /**
     * Create or update a user.
     */
    public function saveUser(): void
    {
        $this->authorizeAdmin();
        $this->userStatus = '';
        $this->validate();

        $data = [
            'nik' => $this->formNik,
            'name' => $this->formName,
            'email' => $this->formEmail,
            'role' => $this->formRole,
            'position' => $this->formPosition,
        ];

        if ($this->formPassword !== '') {
            $data['password'] = $this->formPassword;
        }

        if ($this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $oldRole = $user->role;

            if ($user->id === auth()->id() && $this->formRole !== 'admin') {
                $this->addError('formRole', 'Role akun sendiri tidak dapat diubah.');

                return;
            }

            if ($user->isAdmin() && $this->formRole !== 'admin' && $this->isLastAdmin($user)) {
                $this->addError('formRole', 'Minimal harus ada satu admin.');

                return;
            }

            $user->update($data);

            if ($oldRole !== $this->formRole) {
                $user->permissions = null;
                $user->save();
            }

            $this->syncEmployee($user);

            $this->userStatus = 'Data pengguna diperbarui.';
        } else {
            $data['email_verified_at'] = now();

            $user = User::create($data);
            $this->syncEmployee($user);

            $this->userStatus = 'Pengguna baru ditambahkan.';
        }

        $this->showUserForm = false;
        $this->resetUserForm();
    }

    /**
     * Delete a user.
     */
    public function deleteUser(int $userId): void
    {
        $this->authorizeAdmin();
        $this->userStatus = '';
        $this->resetValidation();

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->addError('user', 'Tidak dapat menghapus akun sendiri.');

            return;
        }

        if ($user->isAdmin() && $this->isLastAdmin($user)) {
            $this->addError('user', 'Minimal harus ada satu admin.');

            return;
        }

        $user->delete();

        if ($this->editingUserId === $userId) {
            $this->cancelUserForm();
        }

        if ($this->selectedUserId === $userId) {
            $this->selectedUserId = null;
            $this->accessDraft = null;
        }

        $this->userStatus = 'Pengguna dihapus.';
    }

    /**
     * Select a user whose access is shown on the right panel.
     */
    public function selectUser(int $userId): void
    {
        // Pindah pengguna membuang draf yang belum disimpan.
        if ($this->selectedUserId !== $userId) {
            $this->accessDraft = null;
        }

        $this->selectedUserId = $userId;
    }

    /**
     * Change the role filter of the user list.
     */
    public function setRoleFilter(string $role): void
    {
        if (! in_array($role, ['all', 'admin', 'karyawan', 'satpam'], true)) {
            return;
        }

        $this->roleFilter = $role;
    }

    /**
     * Turn every module in one group on or off inside the draft.
     */
    public function toggleGroup(int $userId, int $groupKey, bool $on): void
    {
        $this->authorizeAccessManager();

        $group = collect($this->buildGroups())->firstWhere('key', $groupKey);
        $user = User::find($userId);

        if (! $group || ! $user || $user->isAdmin() || $userId !== $this->selectedUserId) {
            return;
        }

        $permissions = $this->accessDraft ?? $user->permissionList();
        $permissions = $on
            ? array_merge($permissions, $group['slugs'])
            : array_diff($permissions, $group['slugs']);

        $this->accessDraft = array_values(array_unique($permissions));
    }

    /**
     * Turn one page permission on or off inside the draft.
     */
    public function toggleAccess(int $userId, string $slug): void
    {
        $this->authorizeAccessManager();

        $user = User::find($userId);

        if (! $user || $user->isAdmin() || $userId !== $this->selectedUserId || ! Modules::find($slug)) {
            return;
        }

        $permissions = $this->accessDraft ?? $user->permissionList();

        $this->accessDraft = in_array($slug, $permissions, true)
            ? array_values(array_diff($permissions, [$slug]))
            : [...$permissions, $slug];
    }

    /**
     * Save the draft of the selected user to the database.
     */
    public function saveAccess(): void
    {
        $this->authorizeAccessManager();

        $user = $this->selectedUserId ? User::find($this->selectedUserId) : null;

        abort_unless($user !== null, 404);

        app(SaveUserAccessPermissionsService::class)->handle(
            $user,
            $this->accessDraft ?? $user->permissionList(),
        );

        $this->accessDraft = null;
    }

    /**
     * Users shown in the left-hand list.
     */
    protected function filteredUsers()
    {
        return User::query()
            ->when(trim($this->userQuery) !== '', function ($query) {
                $term = '%'.trim($this->userQuery).'%';

                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('position', 'like', $term);
                });
            })
            ->when($this->roleFilter !== 'all', fn ($query) => $query->where('role', $this->roleFilter))
            ->orderByRaw("case when role = 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->get();
    }

    /**
     * Page groups shown in the selected user's access panel.
     *
     * @return list<array{key: int, label: string, pages: list<array{slug: string, label: string, section: ?string}>, slugs: list<string>, total: int}>
     */
    protected function buildGroups(): array
    {
        $needle = mb_strtolower(trim($this->moduleQuery));
        $groups = [];

        foreach (Modules::menu() as $groupKey => $group) {
            // Grup navigasi (mis. pintu masuk Pengaturan) bukan halaman.
            if (! empty($group['nav_only'])) {
                continue;
            }

            $pages = [];

            foreach ($group['items'] ?? [] as $item) {
                if (! empty($item['children'])) {
                    foreach ($item['children'] as $child) {
                        if (empty($child['slug'])) {
                            continue;
                        }

                        $page = [
                            'slug' => $child['slug'],
                            'label' => $child['label'],
                            'section' => $item['label'] ?? null,
                        ];

                        if ($this->matchesModule($page, $needle)) {
                            $pages[] = $page;
                        }
                    }

                    continue;
                }

                if (empty($item['slug'])) {
                    continue;
                }

                $page = [
                    'slug' => $item['slug'],
                    'label' => $item['label'],
                    'section' => null,
                ];

                if ($this->matchesModule($page, $needle)) {
                    $pages[] = $page;
                }
            }

            if ($pages === []) {
                continue;
            }

            $groups[] = [
                'key' => $groupKey,
                'label' => $group['label'] ?? 'Lainnya',
                'pages' => $pages,
                'slugs' => array_column($pages, 'slug'),
                'total' => count($pages),
            ];
        }

        return $groups;
    }

    /**
     * Check whether a page matches the module search query.
     */
    protected function matchesModule(array $page, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        $haystack = mb_strtolower($page['label'].' '.($page['section'] ?? ''));

        return str_contains($haystack, $needle);
    }

    /**
     * Change the authenticated user's password, or the selected employee's password when opened via ?nik=.
     */
    public function updatePassword(): void
    {
        $this->resetErrorBag();
        $this->passwordStatus = '';

        if ($this->passwordTargetMissing) {
            $this->addError('newPassword', 'Pegawai ini belum memiliki akun pengguna.');

            return;
        }

        $this->validate([
            'newPassword' => ['required', 'string', 'min:6'],
        ], [
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru minimal 6 karakter.',
        ]);

        $authUser = auth()->user();

        if ($this->passwordTargetUserId !== null && $this->passwordTargetUserId !== $authUser->id) {
            abort_unless($authUser->isAdmin() || $authUser->canAccess('data-pegawai'), 403);
            $user = User::query()->findOrFail($this->passwordTargetUserId);
        } else {
            $user = $authUser;
        }

        $user->password = $this->newPassword;
        $user->save();

        $this->reset('newPassword');
        $this->passwordStatus = 'Password berhasil diubah.';
    }

    /**
     * Resolve the target user when Ubah Password is opened from another employee's profile.
     */
    private function resolvePasswordTarget(string $nik): void
    {
        if ($nik === '') {
            return;
        }

        $authUser = auth()->user();

        if ($authUser->nik === $nik) {
            return;
        }

        abort_unless($authUser->isAdmin() || $authUser->canAccess('data-pegawai'), 403);

        $employee = Employee::query()->with('user')->where('nik', $nik)->first();
        $targetUser = $employee?->user ?? User::query()->where('nik', $nik)->first();

        if (! $targetUser) {
            $this->passwordTargetMissing = true;
            $this->passwordTargetNik = $nik;
            $this->passwordTargetName = $employee?->nama ?? '';

            return;
        }

        $this->passwordTargetUserId = $targetUser->id;
        $this->passwordTargetName = $targetUser->name;
        $this->passwordTargetNik = $targetUser->nik ?: $nik;
    }

    public function render()
    {
        $users = $this->filteredUsers();

        $selectedUser = $this->selectedUserId
            ? User::query()->find($this->selectedUserId)
            : null;

        $savedAccess = $selectedUser ? $selectedUser->permissionList() : [];
        $pendingAccess = $selectedUser && ! $selectedUser->isAdmin()
            ? ($this->accessDraft ?? $savedAccess)
            : [];

        sort($savedAccess);
        sort($pendingAccess);

        return view('pengaturan.index', [
            'panels' => $this->panels(),
            'panel' => $this->panel,
            'users' => $users,
            'selectedUser' => $selectedUser,
            'moduleGroups' => $this->buildGroups(),
            'totalModules' => count(Modules::all()),
            'pendingAccess' => $pendingAccess,
            'accessDirty' => $pendingAccess !== $savedAccess,
        ])->layout('components.layouts.app', [
            'title' => __('Pengaturan'),
            'active' => 'pengaturan',
            'main' => 'set-page',
        ]);
    }

    /**
     * Validation rules for the user form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'formNik' => [
                'required',
                'string',
                'regex:/^\d{4}\.\d{2}\.\d{2}\.\d{2}$/',
                Rule::unique('users', 'nik')->ignore($this->editingUserId),
            ],
            'formName' => ['required', 'string', 'max:255'],
            'formEmail' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'formPassword' => [$this->editingUserId ? 'nullable' : 'required', 'string', 'min:6'],
            'formRole' => ['required', Rule::in(['admin', 'karyawan', 'satpam'])],
            'formPosition' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'formNik.required' => 'NIK wajib diisi.',
            'formNik.regex' => 'Format NIK harus seperti 1232.31.23.12.',
            'formNik.unique' => 'NIK sudah digunakan.',
            'formName.required' => 'Nama wajib diisi.',
            'formEmail.required' => 'Email wajib diisi.',
            'formEmail.email' => 'Format email tidak valid.',
            'formEmail.unique' => 'Email sudah digunakan.',
            'formPassword.required' => 'Password wajib diisi.',
            'formPassword.min' => 'Password minimal 6 karakter.',
            'formRole.required' => 'Role wajib dipilih.',
            'formPosition.required' => 'Posisi wajib diisi.',
        ];
    }

    protected function resetUserForm(): void
    {
        $this->reset([
            'editingUserId',
            'formNik',
            'formName',
            'formEmail',
            'formPassword',
            'formRole',
            'formPosition',
        ]);

        $this->resetValidation();
        $this->formRole = 'karyawan';
    }

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    /**
     * Anyone who can open Hak Akses may turn page access on or off.
     */
    protected function authorizeAccessManager(): void
    {
        abort_unless(auth()->user()?->canAccess('hak-akses'), 403);
    }

    /**
     * Keep the employee record aligned with the saved user account.
     */
    protected function syncEmployee(User $user): void
    {
        app(SyncEmployeeFromUserService::class)->handle($user);
    }

    protected function isLastAdmin(User $user): bool
    {
        return User::query()
            ->where('role', 'admin')
            ->whereKeyNot($user->id)
            ->doesntExist();
    }
}
