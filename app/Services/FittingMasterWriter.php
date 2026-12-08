<?php

namespace App\Services;

use App\Models\Master\MasterFittingLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu tulis ke master fitting. Semua perubahan — lewat form
 * maupun import — melewati kelas ini supaya tidak ada jalur yang bisa
 * melewati pencatatan log. Log dicatat per FIELD: apa yang berubah, dari
 * nilai apa ke nilai apa, oleh siapa.
 */
final class FittingMasterWriter
{
    private int $userId;

    public function __construct(?int $userId = null)
    {
        $this->userId = $userId ?: (int) optional(auth()->user())->id;
    }

    public function create(Model $model, array $attributes, array $context): Model
    {
        return DB::transaction(function () use ($model, $attributes, $context) {
            $model->fill($attributes + ['user_id' => $this->userId])->save();

            foreach ($attributes as $field => $value) {
                $this->log($context, $model, $field, null, $value, $context['action'] ?? 'create');
            }

            return $model;
        });
    }

    public function update(Model $model, array $attributes, array $context): Model
    {
        return DB::transaction(function () use ($model, $attributes, $context) {
            $changes = [];
            foreach ($attributes as $field => $value) {
                $old = $model->getAttribute($field);
                if ($this->same($old, $value)) {
                    continue;
                }
                $changes[$field] = [$old, $value];
            }

            if (!$changes) {
                return $model;
            }

            $model->fill($attributes + ['user_id' => $this->userId])->save();

            foreach ($changes as $field => $pair) {
                $this->log($context, $model, $field, $pair[0], $pair[1], $context['action'] ?? 'update');
            }

            return $model;
        });
    }

    public function delete(Model $model, array $context): void
    {
        DB::transaction(function () use ($model, $context) {
            $this->log($context, $model, null, null, null, $context['action'] ?? 'delete');
            $model->delete();
        });
    }

    public static function normalizeDecimal($raw, string $field = 'value'): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = str_replace(',', '.', trim((string) $raw));
        if ($value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            throw ValidationException::withMessages([
                $field => ['Nilai "' . $raw . '" bukan angka.'],
            ]);
        }

        return $value;
    }

    private function same($old, $new): bool
    {
        if ($old === null || $new === null) {
            return ($old === null || $old === '') && ($new === null || $new === '');
        }

        if (is_numeric($old) && is_numeric($new)) {
            return (float) $old === (float) $new;
        }

        return (string) $old === (string) $new;
    }

    private function log(array $context, Model $model, ?string $field, $old, $new, string $action): void
    {
        MasterFittingLog::create([
            'fitting_id' => $context['fitting_id'],
            'target_type' => $context['target_type'],
            'target_id' => $model->getKey(),
            'target_label' => $context['label'],
            'action' => $action,
            'field' => $field,
            'old_value' => $old === null ? null : (string) $old,
            'new_value' => $new === null ? null : (string) $new,
            'user_id' => $this->userId,
        ]);
    }
}
