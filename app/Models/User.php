<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property int|null $company_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property UserRole $role
 * @property UserStatus $status
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use BelongsToCompany;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'last_login_at',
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
            'company_id' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'last_login_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function assignedOrders(): HasMany
    {
        return $this->hasMany(MaintenanceOrder::class, 'assigned_user_id');
    }

    public function plannedOrders(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class, 'responsible_user_id');
    }

    public function openedOrders(): HasMany
    {
        return $this->hasMany(MaintenanceOrder::class, 'opened_by_user_id');
    }

    public function partsMovements(): HasMany
    {
        return $this->hasMany(PartStockMovement::class, 'performed_by_user_id');
    }

    public function correctiveRequests(): HasMany
    {
        return $this->hasMany(CorrectiveRequest::class, 'created_by_user_id');
    }

    public function scopeForCompany(Builder $query, ?int $companyId): Builder
    {
        return $companyId === null
            ? $query
            : $query->where('company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::ACTIVE);
    }

    public function canManageCompany(): bool
    {
        return $this->role->isManager();
    }

    public function isTechnician(): bool
    {
        return $this->role === UserRole::TECHNICIAN;
    }
}
