<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'create', [], $model->getAttributes());
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'delete', $model->getOriginal(), []);
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $this->record($model, 'update', Arr::only($model->getOriginal(), array_keys($changes)), $changes);
    }

    private function record(Model $model, string $action, array $old, array $new): void
    {
        if (! request()->is('admin/*') || ! auth()->check()) {
            return;
        }
        $ignore = ['id', 'created_at', 'updated_at', 'digest', 'nonce', 'browser', 'visits', 'completed'];
        $old = Arr::except($old, $ignore);
        $new = Arr::except($new, $ignore);
        if (! $old && ! $new) {
            return;
        }
        DB::table('audits')->insert(['user_id' => auth()->id(), 'ip' => request()->ip(), 'entity' => class_basename($model), 'entity_id' => $model->getKey(), 'action' => $action, 'before' => json_encode($old, JSON_THROW_ON_ERROR), 'after' => json_encode($new, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
