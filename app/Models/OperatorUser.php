<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id_operator
 * @property string|null $nama_operator
 * @property string|null $no_wa
 * @property string $nik
 * @property string|null $jabatan
 * @property string $password_op
 * @property string|null $divisi
 * @property string|null $line
 * @property int|string|null $status
 * @property string|null $nik_kanit
 * @property string|null $nama_kanit
 */
class OperatorUser extends Authenticatable
{
    protected $table = 't_operator';

    protected $primaryKey = 'id_operator';

    public $timestamps = false;

    /** @var list<string> */
    protected $hidden = ['password_op'];

    /** @var list<string> */
    protected $fillable = [
        'nama_operator',
        'no_wa',
        'nik',
        'jabatan',
        'password_op',
        'divisi',
        'line',
        'status',
        'nik_kanit',
        'nama_kanit',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password_op;
    }
}
