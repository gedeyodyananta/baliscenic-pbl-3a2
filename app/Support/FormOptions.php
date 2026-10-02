<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Str;

class FormOptions
{
  protected static ?array $resolved = null;

  protected static ?array $dbOverrides = null;

  public static function all(): array
  {
    if (static::$resolved !== null) {
      return static::$resolved;
    }

    $merged = config('form_options', []);

    foreach (static::loadDbOverrides() as $key => $value) {
      if (array_key_exists($key, $merged) && !in_array($key, ['travellers'], true)) {
        $merged[$key] = $value;
      }
    }

    return static::$resolved = $merged;
  }

  public static function get(string $key, mixed $default = []): mixed
  {
    return data_get(static::all(), $key, $default);
  }

  public static function adminSections(): array
  {
    return [
      'journey_types' => [
        'label' => 'Journey Type (Contact Form)',
        'type' => 'pairs',
        'help' => 'Options shown when visitors choose enquiry type on the contact page.',
      ],
      'travel_months' => [
        'label' => 'Preferred Travel Month',
        'type' => 'list',
        'help' => 'Used on the Plan Your Journey form.',
      ],
      'duration_ranges' => [
        'label' => 'Trip Length',
        'type' => 'pairs',
        'help' => 'Duration choices on the plan form.',
      ],
      'arrival_airports' => [
        'label' => 'Arrival Airport',
        'type' => 'pairs',
        'help' => 'Airport dropdown on the plan form.',
      ],
      'hotel_categories' => [
        'label' => 'Hotel Standard',
        'type' => 'pairs',
        'help' => 'Hotel category choices on the plan form.',
      ],
      'room_types' => [
        'label' => 'Room Type',
        'type' => 'pairs',
        'help' => 'Room preference choices on the plan form.',
      ],
      'budget_ranges' => [
        'label' => 'Budget Range',
        'type' => 'pairs',
        'help' => 'Budget dropdown on contact and plan forms. Keep value keys short (e.g. under-1500).',
      ],
      'countries' => [
        'label' => 'Countries',
        'type' => 'list',
        'help' => 'Country dropdown on contact and plan forms.',
      ],
      'titles' => [
        'label' => 'Name Titles',
        'type' => 'list',
        'help' => 'Mr., Mrs., etc. on the plan form.',
      ],
      'interests' => [
        'label' => 'Travel Interests',
        'type' => 'list',
        'help' => 'Checkbox options on the plan form (Wildlife, Beaches, etc.).',
      ],
    ];
  }

  public static function value(string $group, ?string $key, mixed $fallback = null): mixed
  {
    $options = self::get($group, []);

    if ($key === null || $key === '') {
      return $fallback;
    }

    if (array_is_list($options)) {
      return in_array($key, $options, true) ? $key : $fallback;
    }

    return $options[$key] ?? $key;
  }

  public static function allowedValues(string $group): array
  {
    $options = self::get($group, []);

    if (array_is_list($options)) {
      return array_values($options);
    }

    return array_keys($options);
  }

  public static function validationInRule(string $group): string
  {
    $values = self::allowedValues($group);

    return 'in:' . implode(',', array_map(
      fn ($value) => str_replace(',', '\\,', (string) $value),
      $values
    ));
  }

  public static function travellerCount(string $type, mixed $requestValue = null): int
  {
    $config = self::get("travellers.{$type}", []);
    $default = (int) ($config['default'] ?? 0);
    $min = (int) ($config['min'] ?? 0);
    $max = (int) ($config['max'] ?? 99);

    if ($requestValue === null || $requestValue === '') {
      return $default;
    }

    return max($min, min($max, (int) $requestValue));
  }

  public static function travellerRule(string $type, bool $required = false): string
  {
    $config = self::get("travellers.{$type}", []);
    $min = (int) ($config['min'] ?? 0);
    $max = (int) ($config['max'] ?? 99);
    $prefix = $required ? 'required' : 'nullable';

    return "{$prefix}|integer|min:{$min}|max:{$max}";
  }

  public static function totalGuests(int $adults, int $children, int $infants = 0): int
  {
    return max(1, $adults + $children);
  }

  public static function travellerSummary(int $adults, int $children, int $infants = 0, ?string $childrenAges = null): string
  {
    $parts = [];
    $parts[] = $adults . ' ' . ($adults === 1 ? 'Adult' : 'Adults') . ' (12+)';
    $parts[] = $children . ' ' . ($children === 1 ? 'Child' : 'Children') . ' (2–11)';

    if ($infants > 0) {
      $parts[] = $infants . ' ' . ($infants === 1 ? 'Infant' : 'Infants') . ' (under 2)';
    }

    $summary = implode(', ', $parts);

    if ($children > 0 && filled($childrenAges)) {
      $summary .= ' — Ages: ' . trim($childrenAges);
    }

    return $summary;
  }

  public static function budgetLabel(?string $key): ?string
  {
    if (!$key) {
      return null;
    }

    return self::value('budget_ranges', $key);
  }

  public static function prefill(mixed $oldValue, mixed $requestValue = null, mixed $default = null): mixed
  {
    if (old($oldValue) !== null) {
      return old($oldValue);
    }

    if ($requestValue !== null && $requestValue !== '') {
      return $requestValue;
    }

    return $default;
  }

  public static function rowsForAdmin(string $key): array
  {
    $section = static::adminSections()[$key] ?? null;
    $options = static::get($key, []);

    if (!$section) {
      return [];
    }

    if ($section['type'] === 'pairs') {
      return static::pairsToRows(is_array($options) ? $options : []);
    }

    return static::listToRows(is_array($options) ? $options : []);
  }

  public static function pairsToRows(array $pairs): array
  {
    $rows = [];
    foreach ($pairs as $value => $label) {
      $rows[] = ['value' => (string) $value, 'label' => (string) $label];
    }

    return $rows ?: [['value' => '', 'label' => '']];
  }

  public static function listToRows(array $list): array
  {
    $rows = [];
    foreach ($list as $item) {
      $rows[] = ['label' => (string) $item];
    }

    return $rows ?: [['label' => '']];
  }

  public static function normalizeSubmitted(array $sections): array
  {
    $normalized = [];

    foreach (static::adminSections() as $key => $section) {
      $rows = $sections[$key] ?? [];

      if ($section['type'] === 'pairs') {
        $normalized[$key] = static::normalizePairs(is_array($rows) ? $rows : []);
      } else {
        $normalized[$key] = static::normalizeList(is_array($rows) ? $rows : []);
      }
    }

    return $normalized;
  }

  public static function saveOverrides(array $sections): void
  {
    $normalized = static::normalizeSubmitted($sections);
    SiteSetting::set('form_options', json_encode($normalized), 'forms');
    static::$dbOverrides = $normalized;
    static::$resolved = null;
  }

  public static function resetOverrides(): void
  {
    SiteSetting::query()->where('key', 'form_options')->delete();
    static::$dbOverrides = [];
    static::$resolved = null;
  }

  protected static function loadDbOverrides(): array
  {
    if (static::$dbOverrides !== null) {
      return static::$dbOverrides;
    }

    $raw = SiteSetting::get('form_options');

    if (is_array($raw)) {
      return static::$dbOverrides = $raw;
    }

    if (is_string($raw) && $raw !== '') {
      $decoded = json_decode($raw, true);

      return static::$dbOverrides = is_array($decoded) ? $decoded : [];
    }

    return static::$dbOverrides = [];
  }

  protected static function normalizePairs(array $rows): array
  {
    $out = [];

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $value = trim((string) ($row['value'] ?? ''));
      $label = trim((string) ($row['label'] ?? ''));

      if ($value === '' && $label === '') {
        continue;
      }

      if ($value === '') {
        $value = Str::slug($label, '-');
      }

      $out[$value] = $label !== '' ? $label : $value;
    }

    return $out;
  }

  protected static function normalizeList(array $rows): array
  {
    $out = [];

    foreach ($rows as $row) {
      $item = is_array($row)
        ? trim((string) ($row['label'] ?? $row['value'] ?? ''))
        : trim((string) $row);

      if ($item !== '') {
        $out[] = $item;
      }
    }

    return array_values(array_unique($out));
  }
}
