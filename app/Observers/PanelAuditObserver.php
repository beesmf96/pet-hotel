<?php

namespace App\Observers;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * One log line per record created, changed or deleted through a Filament
 * panel: who, in which panel, which record and which fields. Changes made
 * anywhere else (customer pages, jobs, the console) are not logged here.
 *
 * Only the values in SAFE_VALUES are copied into the line. Everything else
 * is named but not copied, so guest notes, review text and addresses never
 * reach the log.
 */
class PanelAuditObserver
{
    private const SAFE_VALUES = ['status', 'is_active', 'is_visible', 'role', 'capacity', 'hotel_id', 'user_id'];

    public function created(Model $model): void
    {
        $this->log('panel.created', $model, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $this->log('panel.updated', $model, Arr::except($model->getChanges(), [$model->getUpdatedAtColumn()]));
    }

    public function deleted(Model $model): void
    {
        $this->log('panel.deleted', $model, $model->getAttributes());
    }

    /** @param  array<string, mixed>  $attributes */
    private function log(string $message, Model $model, array $attributes): void
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null || ! auth()->check()) {
            return;
        }

        Log::notice($message, [
            'panel' => $panel->getId(),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
            'model' => class_basename($model),
            'key' => $model->getKey(),
            'changed' => array_keys($attributes),
            'values' => $this->castValues($model, Arr::only($attributes, self::SAFE_VALUES)),
        ]);
    }

    /**
     * Raw attributes hold database forms ("0", "1"); log them as the model
     * reads them.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function castValues(Model $model, array $values): array
    {
        return collect($values)->map(fn ($value, $key) => $model->getAttribute($key))->all();
    }
}
