<?php

namespace App\Observers;

use App\Models\SetupHistory;
use Illuminate\Database\Eloquent\Model;

class SetupHistoryObserver
{
    private const HIDDEN = ['updated_at', 'created_at', 'deleted_at', 'password'];

    public function created(Model $m): void { $this->log($m, 'created', null, $m->getAttributes()); }

    public function updated(Model $m): void
    {
        $new = $m->getChanges();
        if (!array_diff_key($new, array_flip(self::HIDDEN))) return;
        $old = array_intersect_key($m->getOriginal(), $new);
        $this->log($m, 'updated', $old, $new);
    }

    public function deleted(Model $m): void { $this->log($m, 'deleted', $m->getAttributes(), null); }

    private function log(Model $m, string $action, ?array $old, ?array $new): void
    {
        $strip = fn(?array $a) => $a === null ? null : array_diff_key($a, array_flip(self::HIDDEN));
        try {
            SetupHistory::create([
                'user_id' => auth()->id(),
                'module' => class_basename($m),
                'action' => $action,
                'subject_type' => $m::class,
                'subject_id' => $m->getKey(),
                'old_values' => $strip($old),
                'new_values' => $strip($new),
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
