<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPengajar()) {
            return $kelas->id_pengajar === $user->id;
        }

        if ($user->isMurid()) {
            return $kelas->pendaftaran()
                ->where('id_murid', $user->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isPengajar() || $user->isAdmin();
    }

    public function update(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPengajar() && $kelas->id_pengajar === $user->id;
    }

    public function delete(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPengajar() && $kelas->id_pengajar === $user->id;
    }

    public function viewMembers(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPengajar() && $kelas->id_pengajar === $user->id;
    }

    public function removeMember(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPengajar() && $kelas->id_pengajar === $user->id;
    }
}
