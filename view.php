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
 * Certificate activity dashboard and authorised downloads.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID
$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$tab = optional_param('tab', 'single', PARAM_ALPHA);

$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$piquetcert = $DB->get_record('piquetcert', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/piquetcert:view', $context);

piquetcert_view($piquetcert, $course, $cm, $context);

$is_teacher = has_capability('mod/piquetcert:manage', $context);

// Individual student certificate download.
if ($action === 'download') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new invalid_parameter_exception(get_string('useissuanceform', 'mod_piquetcert'));
    }
    require_sesskey();
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $USER->id, 'D');
    exit();
}

if ($action === 'preview' && $is_teacher) {
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $USER->id, 'I', true);
    exit();
}

if ($action === 'viewuser' && $is_teacher) {
    require_sesskey();
    $target_uid = required_param('userid', PARAM_INT);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !\mod_piquetcert\issuance::existing($piquetcert, $target_uid)) {
        throw new invalid_parameter_exception(get_string('useissuanceform', 'mod_piquetcert'));
    }
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $target_uid, 'I');
    exit();
}

// Batch certificate download as a ZIP archive.
if ($action === 'bulk_zip' && $is_teacher) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new invalid_parameter_exception(get_string('useissuanceform', 'mod_piquetcert'));
    }
    require_sesskey();
    $single_user = optional_param('single_user', 0, PARAM_INT);
    if ($single_user) {
        \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $single_user, 'D');
        exit();
    }
    $selected_users = optional_param_array('selected_users', [], PARAM_INT);

    // The download-all action selects eligible enrolled recipients up to the batch cap.
    if (optional_param('download_all', 0, PARAM_INT)) {
        $enrolled = get_enrolled_users($context, 'mod/piquetcert:receiveissue', 0, 'u.id', null, 0, 101);
        $selected_users = array_keys($enrolled);
    }

    \mod_piquetcert\bulk_exporter::download_zip($piquetcert, $course, $selected_users);
    exit();
}

$PAGE->set_url('/mod/piquetcert/view.php', ['id' => $cm->id, 'tab' => $tab]);
$PAGE->set_title(format_string($piquetcert->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$page = max(0, optional_param('page', 0, PARAM_INT));
$tab = $tab === 'manage' && $is_teacher ? 'manage' : 'single';
$PAGE->requires->js_call_amd('mod_piquetcert/dashboard', 'init');
$data = \mod_piquetcert\output\dashboard::data($piquetcert, $course, $cm, $is_teacher, $tab, $page);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/dashboard', $data);
echo $OUTPUT->footer();
