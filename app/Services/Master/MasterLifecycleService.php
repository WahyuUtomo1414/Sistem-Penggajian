<?php

namespace App\Services\Master;

use App\Models\BaseMasterModel;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MasterLifecycleService
{
    public function delete(BaseMasterModel $record): bool
    {
        return $this->change($record, false);
    }

    public function restore(BaseMasterModel $record): bool
    {
        return $this->change($record, true);
    }

    protected function change(BaseMasterModel $record, bool $restore): bool
    {
        $ability = $restore ? 'restore' : 'delete';
        Gate::authorize($ability, $record);

        return DB::transaction(function () use ($record, $restore, $ability): bool {
            $locked = $record->newQuery()->withTrashed()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize($ability, $locked);

            if ($locked->trashed() !== $restore) {
                throw new DomainException('Status data telah berubah. Muat ulang halaman sebelum mencoba kembali.');
            }

            $restore ? $locked->restore() : $locked->delete();

            activity('master')
                ->causedBy(Auth::user())
                ->performedOn($locked)
                ->withProperties(['code' => $locked->code, 'name' => $locked->name])
                ->log($restore ? 'Data master dipulihkan' : 'Data master dihapus (soft delete)');

            return true;
        }, attempts: 3);
    }
}
