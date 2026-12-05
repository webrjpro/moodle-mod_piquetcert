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
 * Lumen10 Certificates classes course hours.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Workload belongs to the Moodle course representing each discipline. */
final class course_hours {
    public const SHORTNAME = 'carga_horaria';

    /** Install an optional numeric course field without changing existing definitions or values. */
    public static function ensure_field(): void {
        $handler = \core_course\customfield\course_handler::create();
        foreach ($handler->get_fields() as $field) {
            if ($field->get('shortname') === self::SHORTNAME) {
                return;
            }
        }
        $categoryid = $handler->create_category(get_string('academiccoursedata', 'mod_piquetcert'));
        $category = \core_customfield\category_controller::create($categoryid);
        $field = \core_customfield\field_controller::create(0, (object)['type' => 'number'], $category);
        $handler->save_field_configuration($field, (object)[
            'name' => get_string('coursehours', 'mod_piquetcert'), 'shortname' => self::SHORTNAME,
            'type' => 'number', 'description' => get_string('coursehours_help', 'mod_piquetcert'),
            'descriptionformat' => FORMAT_HTML,
            'configdata' => json_encode(['required' => 0, 'uniquevalues' => 0, 'locked' => 0,
                'visibility' => 2, 'defaultvalue' => '', 'minimumvalue' => 0,
                'maximumvalue' => '', 'decimalplaces' => 2, 'display' => '{value}']),
        ]);
    }

    /** Read native custom fields in one batch, retaining legacy titles when no value is entered. */
    public static function read(array $courses): array {
        global $DB;
        $result = [];
        if (!$courses) {
            return $result;
        }
        $handler = \core_course\customfield\course_handler::create();
        $data = $handler->get_instances_data(array_map(fn($c) => (int)$c->id, $courses), true);
        foreach ($courses as $course) {
            $hours = null;
            foreach ($data[$course->id] ?? [] as $value) {
                if ($value->get_field()->get('shortname') !== self::SHORTNAME) {
                    continue;
                }
                $raw = trim((string)$value->get_value());
                if ($raw !== '') {
                    $raw = str_replace(',', '.', $raw);
                    $hours = is_numeric($raw) && is_finite((float)$raw) && (float)$raw >= 0 ? (float)$raw : 0;
                }
                break;
            }
            if ($hours === null) {
                $hours = preg_match('/(\d+(?:[.,]\d+)?)\s*(?:horas|hora|hrs|h)\b/i', $course->fullname, $matches)
                    ? (float)str_replace(',', '.', $matches[1]) : 0;
                // A dedicated TCC course has one native graded activity: count it only once.
                if ($hours <= 0 && class_exists('\\mod_lumen10tcc\\config')) {
                    $items = $DB->get_records('grade_items', ['courseid' => $course->id, 'itemtype' => 'mod']);
                    $item = count($items) === 1 ? reset($items) : false;
                    if ($item && $item->itemmodule === 'lumen10tcc') {
                        $tcc = $DB->get_record('lumen10tcc', ['id' => $item->iteminstance]);
                        $options = $tcc ? \mod_lumen10tcc\config::decode($tcc->config) : [];
                        $hours = max(0, (float)($options['workloadhours'] ?? 0));
                    }
                }
            }
            $result[$course->id] = $hours;
        }
        return $result;
    }
}
