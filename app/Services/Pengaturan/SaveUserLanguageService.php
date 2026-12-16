<?php

namespace App\Services\Pengaturan;

use App\Models\User;

class SaveUserLanguageService
{
    /** @var list<string> */
    public const LANGUAGES = ['ID', 'GB', 'JP'];

    public function handle(User $user, string $language): void
    {
        $user->update(['language' => $language]);
    }
}
