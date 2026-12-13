<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\Tugas;
use App\Models\User;

class TugasPolicy
{
    public function viewAny(User $user, Kelas $kelas): bool
    {
        return $user->can('view', $kelas);
    }

    public function view(User $user, Tugas $tugas): bool
    {
        return $user->can('view', $tugas->kelas);
    }

    public function create(User $user, Kelas $kelas): bool
    {
        return $user->can('update', $kelas);
    }

    public function update(User $user, Tugas $tugas): bool
    {
        return $user->can('update', $tugas->kelas);
    }

    public function delete(User $user, Tugas $tugas): bool
    {
        return $user->can('update', $tugas->kelas);
    }

    public function submit(User $user, Tugas $tugas): bool
    {
        if (! $user->isMurid()) {
            return false;
        }

        return $tugas->kelas->pendaftaran()
            ->where('id_murid', $user->id)
            ->exists();
    }

    public function viewSubmissions(User $user, Tugas $tugas): bool
    {
        return $user->can('update', $tugas->kelas);
    }

    public function grade(User $user, Tugas $tugas): bool
    {
        return $user->can('update', $tugas->kelas);
    }
}
