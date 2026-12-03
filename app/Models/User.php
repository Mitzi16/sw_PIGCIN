<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;

    protected $table = 'users';

    protected $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'password',
        'knowledge_area_id',
        'institution_id',
        'reconocimiento_habilitado'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Verifica si el usuario es Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        // 👇 CORREGIDO: Ahora busca 'SuperAdmin' y 'Admin' que es como están en tu Seeder
        return $this->hasRole('SuperAdmin') || $this->hasRole('Admin');
    }

    public function getRolesArray(): Collection
    {
        return $this->roles()->get()->mapWithKeys(function ($role) {
            return [$role['name'] => true];
        });
    }

    public function getRole(?int $roleId = null, ?string $roleName = null): bool
    {
        if ($roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $roleName = $role->name;
            } else {
                return false;
            }
        }
        return $roleName ? $this->hasRole($roleName) : false;
    }

    public function getDefaultGuardName(): string
    {
        return 'web';
    }

    public function getPermissionArray(): Collection
    {
        return $this->getAllPermissions()->mapWithKeys(function ($permission) {
            return [$permission['name'] => true];
        });
    }

    public function canPermission(string $permissionName): bool
    {
        if (Permission::where('name', $permissionName)->exists()) {
            return $this->hasPermissionTo($permissionName);
        }
        return false;
    }

    public function knowledgeArea()
    {
        return $this->belongsTo(KnowledgeArea::class, 'knowledge_area_id');
    }

    public function mainArea()
    {
        return $this->knowledgeArea?->parent ?? $this->knowledgeArea; 
    }

    public function subArea()
    {
        return $this->knowledgeArea?->parent ? $this->knowledgeArea : null;
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function file()
    {
        return $this->morphOne(File::class, 'fileable');
    }

    public function paymentVoucher()
    {
        return $this->hasMany(PaymentVoucher::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'postulant_id');
    }

    public function evaluations()
    {
        return $this->hasMany(ArticleEvaluation::class, 'user_id');
    }

    public function articleReviews()
    {
        return $this->hasMany(ArticleReview::class, 'reviewer_id');
    }

    // 👇 RELACIÓN PARA LAS CONVOCATORIAS
    public function calls()
    {
        return $this->belongsToMany(Call::class)
                    ->withPivot('status') 
                    ->withTimestamps();
    }
        public function speakers()
    {
        return $this->hasMany(Speaker::class);
    }
}