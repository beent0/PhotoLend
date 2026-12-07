<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['username', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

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
     *
     * Query builder for now because the Reserva/Emprestimo models don't exist yet;
     * switch to relations (reservas(), emprestimosRegistados()) once they do.
     */
    public function canBeDeleted(): bool
    {
        return ! DB::table('reservas')->where('user_id', $this->user_id)->exists()
            && ! DB::table('emprestimos')->where('manager_id', $this->user_id)->exists();
    }
}
