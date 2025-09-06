<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name_user',
        'email',
        'password',
        'phone',
        'address',
        'images_user',
        'roles',
        'is_locked',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->roles === '2';
    }

    public function isCustomer(): bool
    {
        return $this->roles === '1';
    }

    public function isLocked(): bool
    {
        return $this->is_locked === '1';
    }

    public function getStatusAttribute(): string
    {
        return $this->isLocked() ? 'locked' : 'unlocked';
    }

    public function getStatusTextAttribute(): string
    {
        return $this->isLocked() ? 'Đã khóa' : 'Hoạt động';
    }

    public function getRoleTextAttribute(): string
    {
        return $this->roles === '2' ? 'Admin' : 'Khách hàng';
    }

    public function getNameAttribute()
    {
        return $this->name_user;
    }

    public function setNameAttribute($value)
    {
        $this->attributes['name_user'] = $value;
    }

    public function getRoleAttribute()
    {
        return (int) $this->roles;
    }

    public function setRoleAttribute($value)
    {
        $this->attributes['roles'] = (string) $value;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (is_null($user->roles)) {
                $user->roles = '1';
            }
            
            if (!isset($user->attributes['is_locked'])) {
                $user->attributes['is_locked'] = null;
            }
        });
    }
}