<?php

namespace App\Services\Moderation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ModerationSettings
{
    public function current(): array
    {
        return $this->snapshot(DB::table('review_moderation_settings')->where('id', 1)->sole());
    }

    public function update(array $changes, int $actorId): array
    {
        return DB::transaction(function () use ($changes, $actorId): array {
            $query = DB::table('review_moderation_settings')->where('id', 1);
            $current = $this->snapshot($query->lockForUpdate()->sole());
            if ($current['rule_version'] !== (int) $changes['rule_version']) {
                throw new ConflictHttpException('Moderation settings changed. Reload them before saving.');
            }

            $rules = ModerationRules::merge($current['rules'], $changes['rules'] ?? []);
            $mode = $changes['mode'];
            if ($mode === $current['mode'] && $rules === $current['rules']) {
                return $current;
            }
            $version = $current['rule_version'] + 1;
            $query->update([
                'mode' => $mode, 'rules' => json_encode($rules, JSON_THROW_ON_ERROR),
                'rule_version' => $version, 'updated_at' => now(),
            ]);

            $changed = array_filter($rules, fn ($rule, $name) => $rule !== $current['rules'][$name], ARRAY_FILTER_USE_BOTH);
            $history = [];
            foreach ($changed as $name => $rule) {
                $history[$name] = ['before' => $current['rules'][$name], 'after' => $rule];
            }
            DB::table('review_moderation_events')->insert([
                'action' => 'moderation_settings_updated', 'decision_source' => 'manual', 'actor_id' => $actorId,
                'previous_state' => $current['mode'], 'new_state' => $mode, 'rule_version' => $version,
                'matched_rules' => json_encode(array_keys($changed), JSON_THROW_ON_ERROR), 'reason' => 'settings_saved',
                'settings_changes' => json_encode($history, JSON_THROW_ON_ERROR),
            ]);

            return ['mode' => $mode, 'rules' => $rules, 'rule_version' => $version];
        });
    }

    private function snapshot(object $row): array
    {
        $validated = Validator::make([
            'mode' => $row->mode,
            'rules' => $row->rules === null ? [] : json_decode($row->rules, true, 512, JSON_THROW_ON_ERROR),
        ], ['mode' => 'required|in:manual,hybrid'] + ModerationRules::validationRules())->validate();

        return [
            'mode' => $validated['mode'],
            'rules' => ModerationRules::merge(ModerationRules::DEFAULTS, $validated['rules']),
            'rule_version' => (int) $row->rule_version,
        ];
    }
}
