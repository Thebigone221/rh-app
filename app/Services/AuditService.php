<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditService
{
    public function log(
        string $action,
        ?Model $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): AuditLog {
        $request ??= request();

        return AuditLog::create([
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    public function logCreate(Model $model, ?Request $request = null): AuditLog
    {
        return $this->log('created', $model, newValues: $model->toArray(), request: $request);
    }

    public function logUpdate(Model $model, array $oldValues, ?Request $request = null): AuditLog
    {
        return $this->log('updated', $model, oldValues: $oldValues, newValues: $model->toArray(), request: $request);
    }

    public function logDelete(Model $model, ?Request $request = null): AuditLog
    {
        return $this->log('deleted', $model, oldValues: $model->toArray(), request: $request);
    }
}
