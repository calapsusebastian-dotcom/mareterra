<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Registra quién creó, modificó o eliminó cada registro. */
trait Audited
{
    public static function bootAudited(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (Model $m) use ($event) {
                $hidden = ['password', 'remember_token', 'created_at', 'updated_at'];
                $changes = [];
                if ($event === 'updated') {
                    foreach ($m->getChanges() as $k => $v) {
                        if (! in_array($k, $hidden)) {
                            $changes[$k] = ['antes' => $m->getRawOriginal($k), 'despues' => $v];
                        }
                    }
                    if (! $changes) {
                        return;
                    }
                } else {
                    $changes = array_diff_key($m->getAttributes(), array_flip($hidden));
                }
                AuditLog::create([
                    'user_id' => auth()->id(), 'action' => $event, 'model' => class_basename($m),
                    'model_id' => (string) $m->getKey(), 'changes' => $changes,
                ]);
            });
        }
    }
}