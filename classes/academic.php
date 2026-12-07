<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Lumen10 Certificates classes academic.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Native category identifiers, grade normalisation and academic weighting. */
final class academic {
    public static function category(int $categoryid, ?int $year = null, ?\stdClass $preloaded = null): array {
        global $DB;
        $category = ($preloaded !== null && (int)$preloaded->id === $categoryid)
            ? $preloaded
            : ($categoryid > 0 ? $DB->get_record('course_categories', ['id' => $categoryid]) : false);
        $code = $category ? trim((string)($category->idnumber ?? '')) : '';
        $year = $year ?? (int)userdate(time(), '%Y');
        return [
            'turma' => $code !== '' ? $code . '/' . $year : get_string('notprovided', 'mod_piquetcert'),
            'label' => $category ? $category->name . ($code !== '' ? ' - ' . $code : '') : get_string('notprovided', 'mod_piquetcert'),
        ];
    }

    public static function grade($grade, $item): ?float {
        if (!$grade || $grade->finalgrade === null || $item->grademax <= $item->grademin) {
            return null;
        }
        return 10 * ((float)$grade->finalgrade - (float)$item->grademin) / ((float)$item->grademax - (float)$item->grademin);
    }

    public static function format(?float $value): string {
        return $value === null ? '—' : number_format($value, 2, ',', '.');
    }

    /** Require hours and an actual grade for every transcript row; do not calculate a partial average. */
    public static function weighted(array $items): ?float {
        if (!$items) {
            return null;
        }
        $sum = 0;
        $hours = 0;
        foreach ($items as $item) {
            if ($item->ch <= 0 || !isset($item->gradevalue)) {
                return null;
            }
            $sum += $item->ch * $item->gradevalue;
            $hours += $item->ch;
        }
        return $hours > 0 ? $sum / $hours : null;
    }

    /** Completed TCC evidence for this student, including native work groups. */
    public static function tcc(array $courseids, int $userid): array {
        global $DB;
        $result = ['title' => '', 'grade' => null, 'hours' => 0, 'bycourse' => []];
        if (!$courseids || !class_exists('\\mod_lumen10tcc\\groups') || !class_exists('\\mod_lumen10tcc\\config')) {
            return $result;
        }
        [$sql, $params] = $DB->get_in_or_equal($courseids);
        $activities = $DB->get_records_select('lumen10tcc', 'course ' . $sql, $params, 'id');
        if (!$activities) {
            return $result;
        }

        $activityprojects = [];
        $allprojectids = [];
        foreach ($activities as $activity) {
            $pids = array_values(array_map('intval', \mod_lumen10tcc\groups::projects((int)$activity->id, $userid)));
            $activityprojects[(int)$activity->id] = $pids;
            foreach ($pids as $pid) {
                if ($pid > 0) {
                    $allprojectids[$pid] = $pid;
                }
            }
        }
        $projects = $allprojectids ? $DB->get_records_list('lumen10tcc_project', 'id', array_values($allprojectids)) : [];

        $sum = 0;
        $weights = 0;
        $count = 0;
        foreach ($activities as $activity) {
            foreach ($activityprojects[(int)$activity->id] ?? [] as $id) {
                $p = $projects[$id] ?? null;
                if (!$p || !in_array($p->status, ['completed', 'archived'], true) || $p->finalgrade === null) {
                    continue;
                }
                $options = \mod_lumen10tcc\config::decode($p->config);
                $hours = max(0, (float)($options['workloadhours'] ?? 0));
                $result['bycourse'][$activity->course][] = [
                    'id' => $p->id,
                    'title' => $p->title,
                    'grade' => (float)$p->finalgrade,
                    'hours' => $hours,
                ];
                $result['title'] = $p->title;
                $result['hours'] += $hours;
                $weight = $hours > 0 ? $hours : 1;
                $sum += $weight * (float)$p->finalgrade;
                $weights += $weight;
                $count++;
            }
        }
        if ($count) {
            $result['grade'] = $sum / $weights;
        }
        return $result;
    }
}
