<?php

namespace App\Services\Moderation;

final class ModerationRules
{
    public const DEFAULTS = [
        'profanity' => [
            'enabled' => true,
            'en' => ['fuck', 'fucking', 'shit', 'asshole', 'bitch'],
            'id' => ['bangsat', 'bajingan', 'kontol', 'memek', 'goblok', 'dasar anjing'],
        ],
        'promotion' => [
            'enabled' => true,
            'en' => ['buy now', 'use my promo code', 'join my telegram', 'limited time offer'],
            'id' => ['pesan sekarang', 'kode promo saya', 'hubungi whatsapp saya', 'penawaran terbatas'],
            'threshold' => 2,
        ],
        'links' => ['enabled' => true, 'threshold' => 2],
        'repetition' => ['enabled' => true, 'threshold' => 6],
        'duplicates' => ['enabled' => true, 'threshold' => 2],
    ];

    public static function validationRules(): array
    {
        $rules = ['rules' => 'sometimes|array:'.implode(',', array_keys(self::DEFAULTS))];
        foreach (self::DEFAULTS as $name => $defaults) {
            $path = 'rules.'.$name;
            $rules[$path] = 'sometimes|array:'.implode(',', array_keys($defaults));
            $rules[$path.'.enabled'] = 'sometimes|boolean';
            if (isset($defaults['threshold'])) {
                $minimum = match ($name) {
                    'repetition' => 4,
                    'links' => 2,
                    default => 1,
                };
                $rules[$path.'.threshold'] = "sometimes|integer|between:{$minimum},20";
            }
            if (isset($defaults['en'])) {
                foreach (['en', 'id'] as $locale) {
                    $key = $path.'.'.$locale;
                    $rules[$key] = 'sometimes|array|list|max:100';
                    $rules[$key.'.*'] = ['required', 'string', 'max:60', 'regex:/^[\p{L}\p{M}]+(?:[ -][\p{L}\p{M}]+)*$/u'];
                }
            }
        }

        return $rules;
    }

    public static function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $name => $rule) {
            if (isset($rule['enabled'])) {
                $rule['enabled'] = (bool) $rule['enabled'];
            }
            if (isset($rule['threshold'])) {
                $rule['threshold'] = (int) $rule['threshold'];
            }
            $base[$name] = array_replace($base[$name], $rule);
        }

        return $base;
    }
}
