<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Moderation\ModerationRules;
use App\Services\Moderation\ModerationSettings;
use App\Services\Moderation\ReviewModeration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class ModerationSettingsController extends Controller
{
    public function index(ModerationSettings $settings)
    {
        $history = DB::table('review_moderation_events')->where('action', 'moderation_settings_updated')
            ->latest('id')->paginate(20);

        return view('admin.reviews.settings', ['settings' => $settings->current(), 'history' => $history]);
    }

    public function show(ModerationSettings $settings): JsonResponse
    {
        return $this->privateResponse($settings->current());
    }

    public function update(Request $request, ModerationSettings $settings): JsonResponse
    {
        $validation = Validator::make($request->all(), [
            'mode' => 'required|in:manual,hybrid',
            'rule_version' => 'required|integer|min:1',
            'text' => 'prohibited',
            'preview' => 'prohibited',
            'recent_comments' => 'prohibited',
        ] + ModerationRules::validationRules());
        if ($validation->fails()) {
            return $this->privateResponse(['errors' => $validation->errors()->toArray()], 422);
        }

        return $this->privateResponse($settings->update($validation->validated(), $request->user()->id));
    }

    public function preview(Request $request, ModerationSettings $settings, ReviewModeration $moderation): JsonResponse
    {
        $validation = Validator::make($request->all(), [
            'mode' => 'required|in:manual,hybrid',
            'text' => 'required|string|max:2000',
            'recent_comments' => 'sometimes|array|list|max:20',
            'recent_comments.*' => 'required|string|max:2000',
        ] + ModerationRules::validationRules());
        if ($validation->fails()) {
            return $this->privateResponse(['errors' => $validation->errors()->toArray()], 422);
        }
        $draft = $validation->validated();
        $current = $settings->current();
        $current['mode'] = $draft['mode'];
        $current['rules'] = ModerationRules::merge($current['rules'], $draft['rules'] ?? []);

        $decision = $moderation->evaluate($draft['text'], $current, $draft['recent_comments'] ?? []);

        return $this->privateResponse($decision + [
            'matched_rule_labels' => array_map(fn (string $rule) => __('review.rule.'.$rule), $decision['matched_rules']),
        ]);
    }

    public function history(): JsonResponse
    {
        $events = DB::table('review_moderation_events')->where('action', 'moderation_settings_updated')
            ->latest('id')
            ->paginate(20, ['actor_id', 'previous_state', 'new_state', 'rule_version', 'settings_changes', 'created_at'])
            ->through(function ($event) {
                $event->settings_changes = json_decode($event->settings_changes ?? '[]', true, 512, JSON_THROW_ON_ERROR);

                return $event;
            });

        return $this->privateResponse($events->toArray());
    }

    private function privateResponse(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
