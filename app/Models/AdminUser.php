<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string|null $nama_actor
 * @property string $user_name
 * @property string $password
 * @property string|null $posisi
 * @property string|null $kode_bagian
 * @property string|null $bagian
 * @property string|null $divisi
 */
class AdminUser extends Authenticatable
{
    protected $table = 'user';

    protected $primaryKey = 'id';

    public $timestamps = false;

    /** @var list<string> */
    protected $hidden = ['password'];

    /** @var list<string> */
    protected $fillable = [
        'nama_actor',
        'user_name',
        'password',
        'posisi',
        'kode_bagian',
        'bagian',
        'divisi',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password;
    }
}
