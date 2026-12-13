<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\Materi;
use App\Models\User;

class MateriPolicy
{
    public function viewAny(User $user, Kelas $kelas): bool
    {
        return $user->can('view', $kelas);
    }

    public function view(User $user, Materi $materi): bool
    {
        return $user->can('view', $materi->kelas);
    }

    public function create(User $user, Kelas $kelas): bool
    {
        return $user->can('update', $kelas);
    }

    public function update(User $user, Materi $materi): bool
    {
        return $user->can('update', $materi->kelas);
    }

    public function delete(User $user, Materi $materi): bool
    {
        return $user->can('update', $materi->kelas);
    }
}
