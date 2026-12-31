<?php

namespace App\Traits;

use App\Modules\Reports\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Boot the trait.
     */
    public static function bootAuditable()
    {
        static::created(function (Model $model) {
            if (tenant('id')) { // Only log if in tenant context
                $cleanAttributes = $model->getCleanAttributesForAudit($model->getAttributes());
                AuditLog::log(
                    AuditLog::ACTION_CREATE,
                    get_class($model),
                    is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                    $model->getModelNameForAudit(),
                    null,
                    $cleanAttributes,
                    $model->getAuditDescription(AuditLog::ACTION_CREATE)
                );
            }
        });

        static::updated(function (Model $model) {
            if (tenant('id')) { // Only log if in tenant context
                $dirty = $model->getDirty();
                $original = $model->getOriginal();

                // Exclude timestamps if they are the only changes
                $ignoredKeys = ['updated_at'];
                $filteredDirty = array_diff_key($dirty, array_flip($ignoredKeys));

                if (! empty($filteredDirty)) {
                    $oldValues = array_intersect_key($original, $filteredDirty);
                    $newValues = $filteredDirty;

                    $cleanOld = $model->getCleanAttributesForAudit($oldValues);
                    $cleanNew = $model->getCleanAttributesForAudit($newValues);

                    if (! empty($cleanNew)) {
                        AuditLog::log(
                            AuditLog::ACTION_UPDATE,
                            get_class($model),
                            is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                            $model->getModelNameForAudit(),
                            $cleanOld,
                            $cleanNew,
                            $model->getAuditDescription(AuditLog::ACTION_UPDATE)
                        );
                    }
                }
            }
        });

        static::deleted(function (Model $model) {
            if (tenant('id')) { // Only log if in tenant context
                $cleanAttributes = $model->getCleanAttributesForAudit($model->getAttributes());
                AuditLog::log(
                    AuditLog::ACTION_DELETE,
                    get_class($model),
                    is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                    $model->getModelNameForAudit(),
                    $cleanAttributes,
                    null,
                    $model->getAuditDescription(AuditLog::ACTION_DELETE)
                );
            }
        });
    }

    /**
     * Filter out sensitive/hidden fields from audit payload.
     */
    public function getCleanAttributesForAudit(array $attributes): array
    {
        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'remember_token',
            'pin',
            'manager_pin',
            'secret',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'token',
            'access_token',
            'card_number',
            'cvv',
            'credit_card',
            'api_key',
            'secret_key',
        ];

        // Also merge model's hidden fields if any
        if (method_exists($this, 'getHidden')) {
            $sensitiveKeys = array_merge($sensitiveKeys, $this->getHidden());
        }

        $sensitiveKeys = array_unique(array_map('strtolower', $sensitiveKeys));

        foreach ($attributes as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitiveKeys, true)) {
                $attributes[$key] = '********';
            }
        }

        return $attributes;
    }

    /**
     * Get model name for audit log.
     */
    protected function getModelNameForAudit(): string
    {
        if (method_exists($this, 'getAuditName')) {
            return (string) $this->getAuditName();
        }

        // Try common identifier fields
        $fields = [
            'order_number',
            'invoice_number',
            'voucher_number',
            'batch_number',
            'sku',
            'code',
            'employee_code',
            'name',
            'title',
            'email',
            'reference',
            'account_number',
        ];

        foreach ($fields as $field) {
            if (! empty($this->{$field})) {
                return (string) $this->{$field};
            }
        }

        return class_basename($this).' #'.$this->getKey();
    }

    /**
     * Generate contextual description for audit log.
     */
    protected function getAuditDescription(string $action): string
    {
        if (method_exists($this, 'customAuditDescription')) {
            return $this->customAuditDescription($action);
        }

        $modelName = class_basename($this);
        $identifier = $this->getModelNameForAudit();

        return match ($action) {
            AuditLog::ACTION_CREATE => "Created {$modelName}: {$identifier}",
            AuditLog::ACTION_UPDATE => "Updated {$modelName}: {$identifier}",
            AuditLog::ACTION_DELETE => "Deleted {$modelName}: {$identifier}",
            default => ucfirst($action)." {$modelName}: {$identifier}",
        };
    }

    /**
     * Get audit logs for this model.
     */
    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'model', 'model_type', 'model_id');
    }
}
