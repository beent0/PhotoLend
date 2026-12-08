<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    /**
     * role is left out: it is only set explicitly (forceFill / assignment), so a
     * form or API payload cannot grant itself a role.
     *
     * @var list<string>
     */
    protected $fillable = ['username', 'email', 'password'];

    /**
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    // Matches the DB default, so a fresh instance already has the role.
    protected $attributes = ['role' => 'utilizador'];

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
            'role' => Role::class,
        ];
    }

    /**
     * True when the user has any of the given roles.
     */
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isGestor(): bool
    {
        return $this->hasRole(Role::Gestor);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Administrador);
    }

    /**
     * @return HasMany<Reserva, $this>
     */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'user_id', 'user_id');
    }

    /**
     * @return HasMany<Emprestimo, $this>
     */
    public function emprestimosRegistados(): HasMany
    {
        return $this->hasMany(Emprestimo::class, 'manager_id', 'user_id');
    }

    /**
     * The FKs reservas.user_id and emprestimos.manager_id cascade on delete, so
     * deleting a user with history would erase reservations and loans. Only
     * users with no history go.
     */
    public function canBeDeleted(): bool
    {
        return ! $this->reservas()->exists() && ! $this->emprestimosRegistados()->exists();
    }
}
