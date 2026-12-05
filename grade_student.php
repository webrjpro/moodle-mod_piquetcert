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
 * Student transcript and weighted grade entry.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID
$userid = required_param('userid', PARAM_INT); // Student ID

$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$piquetcert = $DB->get_record('piquetcert', ['id' => $cm->instance], '*', MUST_EXIST);
$student = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/piquetcert:manage', $context);
\mod_piquetcert\issuance::require_recipient($piquetcert, $userid);

$record = $DB->get_record('piquetcert_student_records', [
    'piquetcertid' => $piquetcert->id,
    'userid' => $student->id,
]);

$transcript = piquetcert_get_student_transcript($piquetcert, $course->id, $student->id);
$subjects = $transcript['items'];

if (data_submitted()) {
    require_sesskey();
    $tcc_title = optional_param('tcc_title', '', PARAM_TEXT);
    $tcc_concept = optional_param('tcc_concept', '', PARAM_TEXT);
    $input_grades = optional_param_array('grades', [], PARAM_TEXT);


    $saved_grades = [];

    foreach ($subjects as $idx => $d) {
        $val_str = isset($input_grades[$idx]) ? trim($input_grades[$idx]) : '';
        $val_num = (float)str_replace(',', '.', $val_str);

        if ($val_str !== '' && (!is_numeric(str_replace(',', '.', $val_str)) || $val_num < 0 || $val_num > 10)) {
            throw new invalid_parameter_exception(get_string('gradeoutofrange', 'mod_piquetcert'));
        }
        $saved_grades[$idx] = $val_str;

        if ($val_str !== '') {
            $d->gradevalue = $val_num;
        }
    }

    $cr_calculated = \mod_piquetcert\academic::weighted($subjects) ?? 0.00;

    if (!$record) {
        $record = new stdClass();
        $record->piquetcertid = $piquetcert->id;
        $record->userid = $student->id;
        $record->tcc_title = $tcc_title;
        $record->tcc_concept = $tcc_concept;
        $record->custom_grades = json_encode($saved_grades, JSON_UNESCAPED_UNICODE);
        $record->cr_calculated = $cr_calculated;
        $record->timecreated = time();
        $record->timemodified = time();
        $DB->insert_record('piquetcert_student_records', $record);
    } else {
        $record->tcc_title = $tcc_title;
        $record->tcc_concept = $tcc_concept;
        $record->custom_grades = json_encode($saved_grades, JSON_UNESCAPED_UNICODE);
        $record->cr_calculated = $cr_calculated;
        $record->timemodified = time();
        $DB->update_record('piquetcert_student_records', $record);
    }

    redirect(new moodle_url('/mod/piquetcert/view.php', ['id' => $cm->id, 'tab' => 'manage']), get_string('gradesaved', 'mod_piquetcert'), 2);
}

$PAGE->set_url('/mod/piquetcert/grade_student.php', ['id' => $cm->id, 'userid' => $student->id]);
$PAGE->set_title(get_string('gradingpagetitle', 'mod_piquetcert') . fullname($student));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->js_call_amd('mod_piquetcert/grade_student', 'init');

$existing_tcc = $record ? $record->tcc_title : $piquetcert->tcc_title;
$existing_concept = $record ? $record->tcc_concept : $piquetcert->tcc_concept;
$existing_grades = ($record && !empty($record->custom_grades)) ? json_decode($record->custom_grades, true) : [];
foreach ($subjects as $idx => $d) {
    $override = $existing_grades[$idx] ?? '';
    if ($override !== '' && is_numeric(str_replace(',', '.', $override))) {
        $d->gradevalue = (float)str_replace(',', '.', $override);
    }
}
$average = \mod_piquetcert\academic::weighted($subjects);
$currentaverage = $average === null ? get_string('averagepending', 'mod_piquetcert') : \mod_piquetcert\academic::format($average);
if ($transcript['tcc']['grade'] !== null) {
    $existing_tcc = $transcript['tcc']['title'];
    $existing_concept = \mod_piquetcert\academic::format($transcript['tcc']['grade']);
}

$rows = [];
$totalhours = 0;
foreach ($subjects as $index => $subject) {
    $grade = isset($existing_grades[$index]) && $existing_grades[$index] !== ''
        ? $existing_grades[$index] : (isset($subject->gradevalue) ? \mod_piquetcert\academic::format($subject->gradevalue) : '');
    $totalhours += $subject->ch;
    $rows[] = ['index' => $index, 'name' => $subject->name, 'hours' => $subject->ch, 'grade' => $grade, 'teacher' => $subject->professor];
}
$data = [
    'studentname' => fullname($student), 'average' => $currentaverage,
    'url' => $PAGE->url->out(false), 'sesskey' => sesskey(),
    'tcc' => $existing_tcc, 'concept' => $existing_concept, 'subjects' => $rows, 'hours' => $totalhours,
    'backurl' => (new moodle_url('/mod/piquetcert/view.php', ['id' => $cm->id, 'tab' => 'manage']))->out(false),
];
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/grade_student', $data);
echo $OUTPUT->footer();
