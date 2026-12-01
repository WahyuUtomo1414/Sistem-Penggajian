<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

trait AuditedBySoftDelete
{
    public static function bootAuditedBySoftDelete(): void
    {
        static::creating(function (Model $model): void {
            $actorId = static::resolveAuditActorId();
            $model->setAttribute('created_by', $actorId);
        });

        static::updating(function (Model $model): void {
            $actorId = static::resolveAuditActorId();
            $model->setAttribute('updated_by', $actorId);

            if ($model->isDirty('created_by') && $model->getOriginal('created_by') !== null) {
                $model->setAttribute('created_by', $model->getOriginal('created_by'));
            }
        });

        static::deleting(function (Model $model): void {
            if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                return;
            }

            $actorId = static::resolveAuditActorId();
            $model->setAttribute('deleted_by', $actorId);
            $model->saveQuietly();
        });

        static::restoring(function (Model $model): void {
            $actorId = static::resolveAuditActorId();
            $model->setAttribute('deleted_by', null);
            $model->setAttribute('updated_by', $actorId);
        });
    }

    protected static function resolveAuditActorId(): int
    {
        $authenticatedId = Auth::id();

        if ($authenticatedId !== null) {
            return (int) $authenticatedId;
        }

        if (app()->runningInConsole()) {
            if (User::query()->whereKey(1)->exists()) {
                return 1;
            }

            throw new RuntimeException(
                'Actor audit tidak ditemukan. Pastikan user bootstrap tersedia atau pasang Auth::setUser() sebelum menulis data domain.'
            );
        }

        throw new RuntimeException('Actor audit wajib terautentikasi pada permintaan web.');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function getCreatorAttribute(): ?string
    {
        return $this->createdBy?->name;
    }

    public function getUpdaterAttribute(): ?string
    {
        return $this->updatedBy?->name;
    }

    public function getDeleterAttribute(): ?string
    {
        return $this->deletedBy?->name;
    }
}
