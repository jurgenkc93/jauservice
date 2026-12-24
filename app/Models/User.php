<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, \Illuminate\Database\Eloquent\SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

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
            'is_admin' => 'boolean',
            'is_superadmin' => 'boolean',
            'is_blocked' => 'boolean',
            'auth_version' => 'integer',
            'account_revision' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->is_superadmin === true || $this->is_admin === true;
    }

    public function isSuperadmin(): bool { return $this->is_superadmin === true; }
    public function accessRole(): string { return $this->isSuperadmin()?'superadmin':($this->isAdmin()?'admin':($this->access_role==='trusted'?'trusted':'user')); }
    public function isActive(): bool { return !$this->is_blocked && !$this->trashed(); }
    public function isFamilyUser(): bool { return $this->isActive(); }
    public function brandMemberships(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BrandMember::class);
    }
    public function canManageFinance(): bool { return $this->isAdmin() || $this->accessRole()==='trusted'; }
}
