<?php
namespace App\Support;

/**
 * Pure calculation helpers for report cards (no database here, so it is easy to test).
 * The controller gives it plain arrays; it returns totals, grades, averages and positions.
 */
class Report
{
    /** Turn a subject total into [grade, remark] using the bands in config/school.php */
    public static function grade(float $total, array $bands): array
    {
        foreach ($bands as [$min, $grade, $remark]) {
            if ($total >= $min) return [$grade, $remark];
        }
        return ['-', '-'];
    }

    /** Suggested comment for an average (null when there is no average yet) */
    public static function suggest(?float $average, array $comments): string
    {
        if ($average === null) return '';
        foreach ($comments as [$min, $text]) if ($average >= $min) return $text;
        return '';
    }

    /** 1 -> 1st, 2 -> 2nd, 11 -> 11th, 23 -> 23rd */
    public static function ordinal(int $n): string
    {
        if (in_array($n % 100, [11, 12, 13])) return $n . 'th';
        return $n . (['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'][$n % 10]);
    }

    /**
     * @param array $subjects [subjectId => subjectName]
     * @param array $students [studentId => studentName]
     * @param array $scores   ["studentId|subjectId" => ['ca1'=>?, 'ca2'=>?, 'exam'=>?]]  (null = not entered)
     * @param array $bands    grade bands from config
     */
    public static function build(array $subjects, array $students, array $scores, array $bands): array
    {
        $rows = [];
        foreach ($students as $sid => $sname) {
            $subs = []; $grand = 0.0; $count = 0; $pending = [];
            foreach ($subjects as $subId => $subName) {
                $s = $scores[$sid . '|' . $subId] ?? null;
                $all = $s ? [$s['ca1'] ?? null, $s['ca2'] ?? null, $s['ca3'] ?? null, $s['exam'] ?? null] : [];
                $parts = array_filter($all, fn ($v) => $v !== null);
                if (count($parts) === 0) { $subs[$subId] = null; $pending[] = $subName; continue; }

                $total = (float) array_sum($parts);
                [$g, $remark] = self::grade($total, $bands);
                $incomplete = count($parts) < 4;                  // any CA part or the exam still missing
                if ($incomplete) $pending[] = $subName . ' (incomplete)';
                $ca = array_filter([$s['ca1'] ?? null, $s['ca2'] ?? null, $s['ca3'] ?? null], fn ($v) => $v !== null);
                $subs[$subId] = ['ca1' => $s['ca1'] ?? null, 'ca2' => $s['ca2'] ?? null, 'ca3' => $s['ca3'] ?? null, 'ca' => $ca ? (float) array_sum($ca) : null, 'exam' => $s['exam'] ?? null,
                                 'total' => $total, 'grade' => $g, 'remark' => $remark, 'incomplete' => $incomplete];
                $grand += $total; $count++;
            }
            $rows[$sid] = ['name' => $sname, 'subjects' => $subs, 'grand' => $grand, 'count' => $count,
                           'average' => $count ? round($grand / $count, 1) : null,
                           'pending' => $pending, 'complete' => count($pending) === 0, 'position' => null];
        }

        // Positions: highest average = 1st. Equal averages share a position (1,2,2,4).
        $ranked = array_filter($rows, fn ($r) => $r['count'] > 0);
        uasort($ranked, fn ($a, $b) => $b['average'] <=> $a['average']);
        $pos = 0; $i = 0; $prev = null;
        foreach ($ranked as $sid => $r) {
            $i++;
            if ($prev === null || $r['average'] !== $prev) $pos = $i;
            $rows[$sid]['position'] = $pos; $prev = $r['average'];
        }

        // Per-subject class statistics (average / highest / lowest)
        $stats = [];
        foreach ($subjects as $subId => $subName) {
            $totals = [];
            foreach ($rows as $r) if ($r['subjects'][$subId]) $totals[] = $r['subjects'][$subId]['total'];
            $stats[$subId] = $totals ? ['avg' => round(array_sum($totals) / count($totals), 1), 'high' => max($totals), 'low' => min($totals)] : null;
        }

        return ['rows' => $rows, 'stats' => $stats, 'ranked' => count($ranked),
                'final' => count($rows) > 0 && !array_filter($rows, fn ($r) => !$r['complete'])];
    }
}
