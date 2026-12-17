<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * `password => hashed` is what satisfies AUTH · 03 requirement 02:
     * "Password hanya diproses melalui Laravel Hash; tidak pernah disimpan
     * plain text." The cast hashes on assignment, so no controller ever
     * handles a plaintext value beyond the request itself.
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
     * Convenience accessor used by the authenticated shell to render the
     * active role. Returns null when role is unset rather than defaulting to a
     * permissive value.
     */
    public function roleLabel(): ?string
    {
        return $this->role?->label();
    }
}
