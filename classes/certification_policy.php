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
 * Lumen10 Certificates classes certification policy.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Explicit formation-wide certification. Missing/unapproved evidence always denies a new issue. */
final class certification_policy {
    public const DEFAULTS = ['version' => 1, 'enabled' => 0, 'courses' => [], 'formationname' => '', 'minimum' => 7.0,
        'allgrades' => 1, 'completion' => 1, 'tccrequired' => 1, 'tcccms' => [], 'tccminimum' => 7.0,
        'attendancerequired' => 1, 'attendancecms' => [], 'attendancepercent' => 75,
        'documentsrequired' => 1, 'documentcms' => [], 'documentcategories' => [], 'documentsmode' => 'archived',
        'approvedby' => 0, 'approvedat' => 0, 'baseline' => []];

    public static function decode($certificate): ?array {
        if (empty($certificate->certpolicy)) {
            return null;
        }
        try {
            $p = json_decode($certificate->certpolicy, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return null;
        }
        if (!is_array($p) || ($p['version'] ?? 0) !== 1 || empty($p['approvedby']) || empty($p['approvedat'])) {
            return null;
        }
        foreach (['courses', 'tcccms', 'attendancecms', 'documentcms', 'documentcategories', 'baseline'] as $key) {
            if (!isset($p[$key]) || !is_array($p[$key])) {
                return null;
            }
        }
        foreach (['enabled', 'allgrades', 'completion', 'tccrequired', 'attendancerequired', 'documentsrequired'] as $key) {
            if (!isset($p[$key]) || !in_array($p[$key], [0, 1], true)) {
                return null;
            }
        }
        if ($p['allgrades'] !== 1) {
            return null;
        }
        foreach (['courses', 'tcccms', 'attendancecms', 'documentcms', 'documentcategories'] as $key) {
            foreach ($p[$key] as $id) {
                if (!is_int($id) || $id < 1) {
                    return null;
                }
            }
        }
        foreach (['minimum', 'tccminimum'] as $key) {
            if (!isset($p[$key]) || !is_numeric($p[$key]) || !is_finite((float)$p[$key]) || $p[$key] < 7 || $p[$key] > 10) {
                return null;
            }
        }
        if (
            !in_array($p['documentsmode'] ?? '', ['sent', 'approved', 'archived'], true) ||
                ($p['attendancepercent'] ?? 0) < 1 || $p['attendancepercent'] > 100
        ) {
            return null;
        }
        return $p + self::DEFAULTS;
    }

    public static function check(string $key, string $label, bool $passed, string $value, string $detail): array {
        return ['key' => $key, 'label' => $label, 'required' => true, 'passed' => $passed,
            'state' => $passed ? 'met' : 'pending',
            'status' => get_string($passed ? 'requirementmet' : 'requirementpending', 'mod_piquetcert'),
            'value' => $value, 'detail' => $detail];
    }
    private static function ids(mixed $value): array {
        if (!is_array($value) || count($value) > 500) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        $ids = [];
        foreach ($value as $id) {
            if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) {
                throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
            }
            $ids[(int)$id] = (int)$id;
        }
        sort($ids);
        return array_values($ids);
    }
    public static function sources(array $courseids): array {
        $out = ['grades' => [], 'completion' => [], 'sessions' => []];
        global $DB;
        foreach ($courseids as $id) {
            $out['grades'][$id] = array_map('intval', array_keys($DB->get_records_select(
                'grade_items',
                "courseid=? AND itemtype IN ('mod','manual') AND gradetype<>0",
                [$id],
                '',
                'id'
            )));
            $out['completion'][$id] = [];
            foreach (get_fast_modinfo($id, -1)->get_cms() as $cm) {
                if ($cm->completion && $cm->modname !== 'piquetcert') {
                    $out['completion'][$id][] = (int)$cm->id;
                }
            }
        }
        return $out;
    }
    private static function mandatory_documents(array $types): array {
        $result = [];
        foreach ($types as $folder => $items) {
            foreach ($items as $key => $item) {
                if (!empty($item['ativo']) && !empty($item['obrigatorio'])) {
                    $result[] = $folder . ':' . $key;
                }
            }
        }
        return $result;
    }
    /** Authorised saves snapshot the expected grade items, completion activities and attendance sessions. */
    public static function prepare($certificate, array $input): array {
        global $DB, $USER;
        security::require_manager($certificate);
        if (\core_text::strlen(trim($input['reason'] ?? '')) < 10 || \core_text::strlen($input['reason'] ?? '') > 2000) {
            throw new \moodle_exception('securityreason', 'mod_piquetcert');
        }
        $p = self::DEFAULTS;
        foreach (['enabled', 'allgrades', 'completion', 'tccrequired', 'attendancerequired', 'documentsrequired'] as $key) {
            $value = $input[$key] ?? ($key === 'allgrades' ? 1 : 0);
            if (!in_array((string)$value, ['0', '1'], true)) {
                throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
            }
            $p[$key] = (int)$value;
        }
        if (!$p['allgrades']) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        foreach (['minimum', 'tccminimum'] as $key) {
            $v = str_replace(',', '.', trim((string)($input[$key] ?? 7)));
            if (!is_numeric($v) || !is_finite((float)$v) || $v < 7 || $v > 10) {
                throw new \moodle_exception('policyminimum', 'mod_piquetcert');
            }
            $p[$key] = (float)$v;
        }
        $rawpercent = (string)($input['attendancepercent'] ?? 75);
        if (!preg_match('/^(?:[1-9]|[1-9][0-9]|100)$/D', $rawpercent)) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        $p['attendancepercent'] = (int)$rawpercent;
        if ($p['attendancepercent'] < 1 || $p['attendancepercent'] > 100) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        $p['documentsmode'] = $input['documentsmode'] ?? 'archived';
        if (!in_array($p['documentsmode'], ['sent', 'approved', 'archived'], true)) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        foreach (['courses', 'tcccms', 'attendancecms', 'documentcms', 'documentcategories'] as $key) {
            $p[$key] = self::ids($input[$key] ?? []);
        }
        if (
            $p['enabled'] && (!$p['courses'] || count($p['courses']) > 200 ||
                ($p['tccrequired'] && !$p['tcccms']) || ($p['attendancerequired'] && !$p['attendancecms']) ||
                ($p['documentsrequired'] && !$p['documentcms'] && !$p['documentcategories']))
        ) {
            throw new \moodle_exception('policysources', 'mod_piquetcert');
        }
        foreach ($p['courses'] as $id) {
            if ($id === SITEID || !$DB->record_exists('course', ['id' => $id])) {
                throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
            }
            require_capability('moodle/course:manageactivities', \context_course::instance($id));
        }
        $p['formationname'] = trim((string)($input['formationname'] ?? ''));
        if (\core_text::strlen($p['formationname']) > 255) {
            throw new \moodle_exception('policyinvalid', 'mod_piquetcert');
        }
        if ($p['formationname'] === '') {
            $categories = array_unique(array_map(fn($id) => (int)$DB->get_field('course', 'category', ['id' => $id]), $p['courses']));
            $p['formationname'] = count($categories) === 1 ? (string)$DB->get_field('course_categories', 'name', ['id' => reset($categories)]) : $certificate->name;
        }
        $p['baseline'] = self::sources($p['courses']);
        foreach (
            ['tcccms' => ['lumen10tcc'], 'attendancecms' => ['attendance', 'aulaonline'],
                'documentcms' => ['lumen10prontuario']] as $key => $types
        ) {
            foreach ($p[$key] as $id) {
                $cm = get_coursemodule_from_id(null, $id, 0, false, MUST_EXIST);
                if (!in_array($cm->modname, $types, true) || !in_array((int)$cm->course, $p['courses'], true)) {
                    throw new \moodle_exception('policysources', 'mod_piquetcert');
                }
                require_capability('moodle/course:manageactivities', \context_course::instance($cm->course));
                if ($key === 'attendancecms' && $cm->modname === 'attendance') {
                    $p['baseline']['sessions'][$id] = array_map('intval', array_keys($DB->get_records(
                        'attendance_sessions',
                        ['attendanceid' => $cm->instance],
                        '',
                        'id'
                    )));
                    if ($p['enabled'] && !$p['baseline']['sessions'][$id]) {
                        throw new \moodle_exception('policynosessions', 'mod_piquetcert');
                    }
                }
                if ($key === 'tcccms' && (!class_exists('\\mod_lumen10tcc\\groups') || !class_exists('\\mod_lumen10tcc\\documents'))) {
                    throw new \moodle_exception('policytccmissing', 'mod_piquetcert');
                }
                if ($key === 'documentcms') {
                    if (!class_exists('\\local_lumen10_prontuario\\document_types')) {
                        throw new \moodle_exception('policyprontuariomissing', 'mod_piquetcert');
                    }
                    $p['baseline']['documents']['cm:' . $id] = self::mandatory_documents(
                        \local_lumen10_prontuario\document_types::activity((int)$cm->instance)
                    );
                }
            }
        }
        $categories = [];
        foreach ($p['courses'] as $id) {
            $categories[] = (int)$DB->get_field('course', 'category', ['id' => $id]);
        }
        foreach ($p['documentcategories'] as $id) {
            if (!class_exists('\\local_lumen10_prontuario\\document_types')) {
                throw new \moodle_exception('policyprontuariomissing', 'mod_piquetcert');
            }
            if (!in_array($id, $categories, true)) {
                throw new \moodle_exception('policysources', 'mod_piquetcert');
            }
            $p['baseline']['documents']['category:' . $id] = self::mandatory_documents(
                \local_lumen10_prontuario\document_types::global_types()
            );
        }
        $p['approvedby'] = (int)$USER->id;
        $p['approvedat'] = time();
        return $p;
    }
    public static function save($certificate, array $input): void {
        global $DB;
        security::locked((int)$certificate->id, function () use ($certificate, $input, $DB) {
            $p = self::prepare($certificate, $input);
            $tx = $DB->start_delegated_transaction();
            try {
                $DB->set_field('piquetcert', 'certpolicy', json_encode($p, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ['id' => $certificate->id]);
                security::audit($certificate, 'policy_approved', 0, ['policyhash' => hash('sha256', json_encode($p)), 'enabled' => $p['enabled'], 'reason' => $input['reason']]);
                $tx->allow_commit();
            } catch (\Throwable $e) {
                $tx->rollback($e);
            }
        });
    }
    private static function grade(int $itemid, int $userid): ?float {
        global $DB;
        $item = $DB->get_record('grade_items', ['id' => $itemid]);
        $g = $DB->get_record('grade_grades', ['itemid' => $itemid, 'userid' => $userid]);
        if (
            !$item || !$g || (int)$item->gradetype !== GRADE_TYPE_VALUE || $item->needsupdate ||
                $item->grademax <= $item->grademin || $g->finalgrade === null ||
                !is_finite((float)$g->finalgrade) || $g->finalgrade < $item->grademin || $g->finalgrade > $item->grademax ||
                ($item->hidden && ($item->hidden == 1 || $item->hidden > time())) ||
                ($g->hidden && ($g->hidden == 1 || $g->hidden > time()))
        ) {
            return null;
        }
        return academic::grade($g, $item);
    }
    private static function module(int $cmid, string $modname, int $userid, array $courses): ?\cm_info {
        global $DB;
        $cm = get_coursemodule_from_id($modname, $cmid, 0, false, IGNORE_MISSING);
        if (
            !$cm || !$DB->get_field('modules', 'visible', ['name' => $modname]) || !in_array((int)$cm->course, $courses, true) ||
                !is_enrolled(\context_course::instance($cm->course), $userid, '', true)
        ) {
            return null;
        }
        $info = get_fast_modinfo($cm->course, $userid)->get_cm($cmid);
        return $info->uservisible && has_capability('mod/' . $modname . ':view', $info->context, $userid) ? $info : null;
    }
    public static function requirements($certificate, int $userid, bool $deep = false): array {
        global $DB, $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/completionlib.php');
        $p = self::decode($certificate);
        $checks = [self::check(
            'security',
            get_string('securitycheck', 'mod_piquetcert'),
            !security::held((int)$certificate->id, $userid),
            '—',
            get_string('securityheld', 'mod_piquetcert')
        )];
        $checks[] = self::check(
            'policy',
            get_string('policycheck', 'mod_piquetcert'),
            $p !== null && !empty($p['enabled']) && !empty($p['courses']),
            '—',
            get_string('policypending', 'mod_piquetcert')
        );
        if (!$p || empty($p['enabled']) || !$p['courses']) {
            return $checks;
        }
        foreach ($p['courses'] as $id) {
            $course = $DB->get_record('course', ['id' => $id]);
            $active = $course && is_enrolled(\context_course::instance($id), $userid, '', true) &&
                ($course->visible || has_capability('moodle/course:viewhiddencourses', \context_course::instance($id), $userid));
            $label = $active ? $course->fullname : get_string('requiredmodule', 'mod_piquetcert', $id);
            $checks[] = self::check(
                'enrolment_' . $id,
                $label . ' · ' . get_string('policyenrolment', 'mod_piquetcert'),
                (bool)$active,
                '—',
                get_string('policyenrolmentpending', 'mod_piquetcert')
            );
            if (!$active) {
                continue;
            }
            $program = academic_registry::program($certificate);
            $gradesrequired = !$program || !in_array($program->kind, academic_registry::AUTO, true) || !empty(academic_registry::configuration($program)['gradesrequired']);
            if ($gradesrequired) {
                $items = $DB->get_records_select('grade_items', "courseid=? AND (itemtype='course' OR (itemtype IN ('mod','manual') AND gradetype<>0))", [$id], 'id');
                $courseitems = array_filter($items, fn($i) => $i->itemtype === 'course');
                $valid = count($courseitems) === 1;
                $lowest = null;
                $count = 0;
                $expected = $p['allgrades'] ? ($p['baseline']['grades'][$id] ?? []) : [];
                if (array_diff($expected, array_keys($items))) {
                    $valid = false;
                }
                foreach ($items as $item) {
                    if (!$p['allgrades'] && $item->itemtype !== 'course') {
                        continue;
                    }
                    $v = self::grade((int)$item->id, $userid);
                    $count++;
                    $valid = $valid && $v !== null && $v >= $p['minimum'];
                    if ($v !== null) {
                        $lowest = $lowest === null ? $v : min($lowest, $v);
                    }
                }
                $checks[] = self::check(
                    'grades_' . $id,
                    $label . ' · ' . get_string('policygrades', 'mod_piquetcert'),
                    $valid && $count > 0,
                    $lowest === null ? '—' : academic::format($lowest) . ' / 10',
                    get_string('policygradespending', 'mod_piquetcert', $p['minimum'])
                );
            } else if (!$p['completion'] && !$p['attendancerequired']) {
                $checks[] = self::check('evidence_' . $id, $label, false, '—', get_string('academicinvalid', 'mod_piquetcert'));
            }
            if ($p['completion']) {
                $info = get_fast_modinfo($course, $userid);
                $completion = new \completion_info($course);
                $tracked = [];
                foreach ($info->get_cms() as $cm) {
                    if ($cm->completion && $cm->modname !== 'piquetcert') {
                        $tracked[$cm->id] = $cm;
                    }
                }
                $complete = !empty($tracked) && $completion->is_enabled() &&
                    !array_diff($p['baseline']['completion'][$id] ?? [], array_keys($tracked));
                $done = 0;
                foreach ($tracked as $cm) {
                    $state = (int)$completion->get_data($cm, false, $userid)->completionstate;
                    if ($cm->uservisible && in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
                        $done++;
                    } else {
                        $complete = false;
                    }
                }
                $checks[] = self::check(
                    'completion_' . $id,
                    $label . ' · ' . get_string('policycompletion', 'mod_piquetcert'),
                    $complete,
                    $done . ' / ' . count($tracked),
                    get_string('policycompletionpending', 'mod_piquetcert')
                );
            }
        }
        if ($p['tccrequired']) {
            $checks = array_merge($checks, self::tcc($p, $userid));
        }
        if ($p['attendancerequired']) {
            $checks = array_merge($checks, self::attendance($p, $userid));
        }
        if ($p['documentsrequired']) {
            $checks = array_merge($checks, self::documents($p, $userid, $deep));
        }
        return $checks;
    }
    private static function tcc(array $p, int $userid): array {
        global $DB;
        $hasintegration = class_exists('\\mod_lumen10tcc\\groups') && class_exists('\\mod_lumen10tcc\\documents');
        $passed = !empty($p['tcccms']) && $hasintegration;
        $values = [];
        if ($hasintegration) {
            foreach ($p['tcccms'] as $id) {
                $cm = self::module($id, 'lumen10tcc', $userid, $p['courses']);
                if (!$cm) {
                    $passed = false;
                    continue;
                }
                $projects = \mod_lumen10tcc\groups::projects((int)$cm->instance, $userid);
                if (count($projects) !== 1) {
                    $passed = false;
                    continue;
                }
                $project = $DB->get_record('lumen10tcc_project', ['id' => reset($projects), 'tccid' => $cm->instance]);
                $version = $project ? $DB->get_record('lumen10tcc_version', ['id' => $project->finalversionid, 'projectid' => $project->id]) : false;
                if (
                    !$project || !in_array($project->status, ['completed', 'archived'], true) ||
                        !in_array($project->result, ['passed', 'corrections'], true) ||
                        $project->finalgrade === null || $project->finalgrade < $p['tccminimum'] || $project->finalgrade > 10 ||
                        !$version || $version->status !== 'approved' || !$version->frozen ||
                        $DB->record_exists_select('lumen10tcc_correction', 'projectid=? AND approvedby=0', [$project->id])
                ) {
                    $passed = false;
                    continue;
                }
                try {
                    $file = \mod_lumen10tcc\documents::file($version);
                } catch (\moodle_exception $e) {
                    $passed = false;
                    continue;
                }
                if (!$file || $file->get_filesize() < 1) {
                    $passed = false;
                    continue;
                }
                $values[] = (float)$project->finalgrade;
            }
        }
        $mean = $values ? array_sum($values) / count($values) : null;
        return [self::check(
            'tcc',
            get_string('policytcc', 'mod_piquetcert'),
            $passed && $mean !== null && $mean >= $p['tccminimum'],
            $mean === null ? '—' : academic::format($mean) . ' / 10',
            get_string('policytccpending', 'mod_piquetcert', $p['tccminimum'])
        )];
    }
    private static function attendance(array $p, int $userid): array {
        global $DB;
        $checks = [];
        if (!$p['attendancecms']) {
            return [self::check('attendance', get_string('policyattendance', 'mod_piquetcert'), false, '—', get_string('policysources', 'mod_piquetcert'))];
        }
        foreach ($p['attendancecms'] as $id) {
            $native = get_coursemodule_from_id(null, $id, 0, false, IGNORE_MISSING);
            $cm = $native && in_array($native->modname, ['attendance', 'aulaonline'], true) ?
                self::module($id, $native->modname, $userid, $p['courses']) : null;
            $valid = (bool)$cm;
            $required = 0;
            $present = 0;
            if ($cm && $cm->modname === 'attendance') {
                $sessions = $DB->get_records('attendance_sessions', ['attendanceid' => $cm->instance]);
                if (array_diff($p['baseline']['sessions'][$id] ?? [], array_keys($sessions))) {
                    $valid = false;
                }
                foreach ($sessions as $s) {
                    if ($s->groupid && !groups_is_member((int)$s->groupid, $userid)) {
                        continue;
                    }
                    $required += max(0, (int)$s->duration);
                    if ($s->duration <= 0 || $s->sessdate + $s->duration > time()) {
                        $valid = false;
                        continue;
                    }
                    $logs = $DB->get_records('attendance_log', ['sessionid' => $s->id, 'studentid' => $userid]);
                    if (count($logs) !== 1) {
                        $valid = false;
                        continue;
                    }
                    $log = reset($logs);
                    $status = $DB->get_record('attendance_statuses', ['id' => $log->statusid,
                        'attendanceid' => $cm->instance, 'setnumber' => $s->statusset, 'deleted' => 0]);
                    $max = (float)$DB->get_field_sql('SELECT MAX(grade) FROM {attendance_statuses} WHERE attendanceid=? AND setnumber=? AND deleted=0', [$cm->instance, $s->statusset]);
                    $marker = $DB->get_record('user', ['id' => $log->takenby, 'deleted' => 0, 'suspended' => 0]);
                    if (
                        !$status || $max <= 0 || !$marker || $marker->id == $userid || !$log->timetaken ||
                            $log->timetaken > time() || !has_capability('mod/attendance:takeattendances', $cm->context, $marker)
                    ) {
                        $valid = false;
                        continue;
                    }
                    $present += $s->duration * min(1, max(0, (float)$status->grade / $max));
                }
            } else if ($cm) {
                $a = $DB->get_record('aulaonline', ['id' => $cm->instance]);
                $valid = $a && $a->enableattendance && ($a->videotype === 'live' || !$a->videotype) &&
                    in_array($a->streamstatus, ['ended', 'processing', 'ready'], true) && $a->livestarttime > 0 &&
                    $a->liveendtime > $a->livestarttime && $a->liveendtime <= time();
                if ($valid) {
                    $required = (int)$a->liveendtime - (int)$a->livestarttime;
                    $present = min($required, max(0, (int)$DB->get_field_sql('SELECT COALESCE(SUM(duration),0) FROM {aulaonline_attendance} WHERE aulaonlineid=? AND userid=?', [$cm->instance, $userid])));
                }
            }
            $percent = $required > 0 ? 100 * $present / $required : null;
            $checks[] = self::check(
                'attendance_' . $id,
                get_string('policyattendance', 'mod_piquetcert') .
                ($cm ? ' · ' . $cm->name : ' #' . $id),
                $valid && $percent !== null && $percent >= $p['attendancepercent'],
                $percent === null ? '—' : format_float($percent, 2) . '%',
                get_string('policyattendancepending', 'mod_piquetcert', $p['attendancepercent'])
            );
        }
        return $checks;
    }
    private static function documents(array $p, int $userid, bool $deep): array {
        global $DB, $CFG;
        $checks = [];
        $sources = [];
        foreach ($p['documentcategories'] as $id) {
            if (
                !class_exists('\\local_lumen10_prontuario\\document_types') ||
                !is_readable($CFG->dirroot . '/local/lumen10_prontuario/lib.php')
            ) {
                $sources[] = null;
                continue;
            }
            require_once($CFG->dirroot . '/local/lumen10_prontuario/lib.php');
            $processes = $DB->get_records('local_lumen10_prontuario_processo', ['userid' => $userid, 'categoryid' => $id], 'id DESC');
            $sources[] = ['prefix' => 'local_lumen10_prontuario', 'process' => $processes ? reset($processes) : false,
                'context' => \context_system::instance(), 'source' => get_string('categorynumber', 'mod_piquetcert', $id), 'key' => 'category:' . $id];
        }
        foreach ($p['documentcms'] as $id) {
            $cm = self::module($id, 'lumen10prontuario', $userid, $p['courses']);
            if (
                !$cm || !class_exists('\\local_lumen10_prontuario\\document_types') ||
                !is_readable($CFG->dirroot . '/mod/lumen10prontuario/lib.php')
            ) {
                $sources[] = null;
                continue;
            }
            require_once($CFG->dirroot . '/mod/lumen10prontuario/lib.php');
            $processes = $DB->get_records('lumen10prontuario_proc', ['userid' => $userid, 'prontuarioid' => $cm->instance], 'id DESC');
            $sources[] = ['prefix' => 'lumen10prontuario', 'process' => $processes ? reset($processes) : false,
                'context' => $cm->context, 'source' => $cm->name, 'key' => 'cm:' . $id];
        }
        if (!$sources) {
            $sources[] = null;
        }
        foreach ($sources as $i => $source) {
            $valid = $source && $source['process'];
            $done = 0;
            $required = 0;
            if ($valid) {
                $prefix = $source['prefix'];
                $process = $source['process'];
                $states = ['sent' => ['enviado', 'em_analise', 'pendencia_respondida', 'aprovado', 'arquivado'], 'approved' => ['aprovado', 'arquivado'], 'archived' => ['arquivado']];
                $valid = in_array($process->status, $states[$p['documentsmode']], true);
                $pending = $prefix === 'lumen10prontuario' ? 'lumen10prontuario_pend' : $prefix . '_pendencias';
                $valid = $valid && !$DB->record_exists($pending, ['processoid' => $process->id, 'status' => 'aberta']);
                $data = $DB->get_record($prefix . '_dados', ['processoid' => $process->id, 'userid' => $userid]);
                foreach (['cpf', 'rg_cnh', 'data_nasc', 'telefone', 'endereco', 'cidade', 'uf', 'cep'] as $key) {
                    if (!$data || trim((string)($data->$key ?? '')) === '') {
                        $valid = false;
                    }
                }
                $foldersfn = $prefix . '_get_pastas';
                if (!function_exists($foldersfn)) {
                    $valid = false;
                    $folders = [];
                } else {
                    $folders = $foldersfn((int)$process->id);
                }
                $currenttypes = [];
                foreach ($folders as $folderkey => $folder) {
                    $currenttypes[$folderkey] = $folder['tipos_permitidos'];
                }
                if (array_diff($p['baseline']['documents'][$source['key']] ?? [], self::mandatory_documents($currenttypes))) {
                    $valid = false; // Removing/changing a mandatory document requires manager reapproval.
                }
                foreach ($folders as $folderkey => $folder) {
                    foreach ($folder['tipos_permitidos'] as $type => $config) {
                        if (empty($config['ativo']) || empty($config['obrigatorio'])) {
                            continue;
                        }
                        $required++;
                        $docs = array_filter($folder['docs'], fn($d) => $d->tipo_doc === $type && $d->userid == $userid);
                        usort($docs, fn($a, $b) => [$b->versao, $b->id] <=> [$a->versao, $a->id]);
                        $doc = $docs ? reset($docs) : null;
                        $file = $doc ? get_file_storage()->get_file_by_id((int)$doc->fileid) : null;
                        $ok = $file && !$file->is_directory() && $file->get_filesize() > 0 &&
                            $file->get_filesize() == $doc->filesize && $file->get_contextid() == $source['context']->id &&
                            $file->get_component() === ($prefix === 'lumen10prontuario' ? 'mod_lumen10prontuario' : $prefix) &&
                            $file->get_filearea() === 'documentos' && $file->get_itemid() == $doc->id &&
                            in_array($doc->status, ['enviado', 'aprovado', 'arquivado'], true);
                        if ($ok && $deep) {
                            try {
                                $handle = $file->get_content_file_handle();
                                $hash = hash_init('sha256');
                                hash_update_stream($hash, $handle);
                                fclose($handle);
                                $ok = preg_match('/^[a-f0-9]{64}$/D', (string)$doc->filehash) && hash_equals($doc->filehash, hash_final($hash));
                            } catch (\Throwable $e) {
                                $ok = false;
                            }
                        }
                        if ($ok) {
                            $done++;
                        } else {
                            $valid = false;
                        }
                    }
                }
            }
            $checks[] = self::check(
                'documents_' . $i,
                get_string('policydocuments', 'mod_piquetcert') .
                ($source ? ' · ' . $source['source'] : ''),
                (bool)$valid,
                $done . ' / ' . $required,
                get_string('policydocumentspending', 'mod_piquetcert')
            );
        }
        return $checks;
    }
}
