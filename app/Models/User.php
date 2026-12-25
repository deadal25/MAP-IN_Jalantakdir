<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'Users';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    public function getIdAttribute() { return $this->attributes['ID'] ?? null; }
    public function getNameAttribute() { return $this->attributes['Nama'] ?? null; }
    public function getEmailAttribute() { return $this->attributes['Email'] ?? null; }
    public function getPasswordAttribute() { return $this->attributes['Password'] ?? null; }
    public function getRoleAttribute() { return $this->attributes['Role'] ?? null; }
    public function getDivisionAttribute() { return $this->attributes['Divisi'] ?? null; }
    public function getDepartmentAttribute() { return $this->attributes['Departemen'] ?? null; }
    public function getPositionAttribute() { return $this->attributes['Jabatan'] ?? null; }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'Nama',
        'Email',
        'Password',
        'Role',
        'Divisi',
        'Departemen',
        'Jabatan',
        'Dibuat Pada',
    ];

    /**
     * Check if user is Super Admin
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Check if user is HR Admin
     */
    public function isHrAdmin(): bool
    {
        return $this->role === 'hr_admin';
    }

    public function isDivisionHead(): bool
    {
        return $this->role === 'division_head';
    }

    /**
     * Human-readable role label
     */
    public function getRoleNameAttribute(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin',
            'division_head' => 'Division Head',
            default => 'HR Admin',
        };
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
