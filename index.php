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
 * Certificates available in a course.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_login($course);
$PAGE->set_url('/mod/piquetcert/index.php', ['id' => $id]);
$PAGE->set_context(context_course::instance($id));
$PAGE->set_title(format_string($course->fullname) . ': ' . get_string('modulenameplural', 'mod_piquetcert'));
$PAGE->set_heading(format_string($course->fullname));
$rows = [];
foreach (get_all_instances_in_course('piquetcert', $course) as $certificate) {
    $rows[] = ['name' => format_string($certificate->name, true, ['context' => $PAGE->context]),
        'url' => (new moodle_url('/mod/piquetcert/view.php', ['id' => $certificate->coursemodule]))->out(false)];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/index', ['certificates' => $rows, 'hascertificates' => (bool)$rows]);
echo $OUTPUT->footer();
