<?php

namespace App\Repositories;

use App\Models\AdminUser;
use App\Models\OperatorUser;
use Illuminate\Support\Facades\DB;

class AuthRepository
{
    public function findAdminByCredentials(string $userName, string $password, ?string $divisi = null): ?AdminUser
    {
        $query = AdminUser::query()
            ->where('user_name', $userName)
            ->where('password', $password);

        if ($divisi !== null && $divisi !== '') {
            $query->where('divisi', $divisi);
        }

        /** @var AdminUser|null $user */
        $user = $query->first();

        return $user;
    }

    public function findActiveOperatorByCredentials(string $nik, string $password, ?string $divisi = null): ?OperatorUser
    {
        $query = OperatorUser::query()
            ->where('nik', $nik)
            ->where('password_op', $password)
            ->where('status', 1);

        if ($divisi !== null && $divisi !== '') {
            $query->where('divisi', $divisi);
        }

        /** @var OperatorUser|null $operator */
        $operator = $query->first();

        return $operator;
    }

    public function findOperatorById(int $idOperator): ?OperatorUser
    {
        /** @var OperatorUser|null $operator */
        $operator = OperatorUser::query()->where('id_operator', $idOperator)->first();

        return $operator;
    }

    public function updateOperatorPassword(int $idOperator, string $newPassword): int
    {
        return DB::table('t_operator')
            ->where('id_operator', $idOperator)
            ->update(['password_op' => $newPassword]);
    }
}
