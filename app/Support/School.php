<?php
namespace App\Support;

use App\Models\SchoolClass;

/**
 * Gives the report-card settings that apply to ONE class.
 * Base settings come from config/school.php; a class level (junior / senior / primary) may override some of them.
 */
class School
{
    /** 'JSS 1' -> 'junior', 'SS 2 A' -> 'senior', 'Primary 3' -> 'primary', anything else -> 'senior' */
    public static function levelKey(string $className): string
    {
        foreach (config('school.levels') as $key => $level) {
            if (preg_match($level['match'], $className)) return $key;
        }
        return 'senior';
    }

    /** Full settings array for a class (or a class name) */
    public static function settings($class): array
    {
        $name = $class instanceof SchoolClass ? $class->name : (string) $class;
        $key = self::levelKey($name);
        $base = config('school');
        $level = $base['levels'][$key] ?? ['label' => '', 'override' => []];
        // array_replace: an override REPLACES a whole setting (e.g. a new 'parts' list), it does not merge into it
        return array_replace($base, $level['override'] ?? []) + ['level' => $key, 'level_label' => $level['label'] ?? ''];
    }
}
