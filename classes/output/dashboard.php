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
 * Lumen10 Certificates classes output dashboard.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\output;

defined('MOODLE_INTERNAL') || die();

use mod_piquetcert\issuance;

/** Read-only presentation of certification evidence. Opening the page never issues a certificate. */
final class dashboard {
    public static function data($certificate, $course, $cm, bool $manager, string $tab, int $page): array {
        global $USER, $OUTPUT;
        $base = ['id' => $cm->id];
        $manage = $manager && $tab === 'manage';
        $data = [
            'cmid' => $cm->id, 'name' => format_string($certificate->name),
            'coursename' => format_string($course->fullname), 'institution' => $certificate->institution_name,
            'intro' => format_module_intro('piquetcert', $certificate, $cm->id),
            'courseurl' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'singleurl' => (new \moodle_url('/mod/piquetcert/view.php', $base))->out(false),
            'manageurl' => (new \moodle_url('/mod/piquetcert/view.php', $base + ['tab' => 'manage']))->out(false),
            'previewurl' => (new \moodle_url('/mod/piquetcert/view.php', $base + ['action' => 'preview']))->out(false),
            'editurl' => (new \moodle_url('/course/modedit.php', ['update' => $cm->id, 'return' => 1]))->out(false),
            'verifyurl' => (new \moodle_url('/mod/piquetcert/verify.php'))->out(false),
            'manager' => $manager, 'manage' => $manage, 'single' => !$manage, 'sesskey' => sesskey(),
            'canconfigure' => has_capability('mod/piquetcert:configurepolicy', issuance::context($certificate)),
            'policyurl' => (new \moodle_url('/mod/piquetcert/policy.php', $base))->out(false),
            'academicurl' => (new \moodle_url('/mod/piquetcert/academic.php', $base))->out(false),
        ];
        if (!$manage) {
            return $data + self::student($certificate, $course, $cm, $USER->id);
        }

        $context = \context_module::instance($cm->id);
        $total = count_enrolled_users($context, 'mod/piquetcert:receiveissue', 0, true);
        $pagesize = 50;
        $page = min(max(0, $page), max(0, (int)ceil($total / $pagesize) - 1));
        $students = get_enrolled_users(
            $context,
            'mod/piquetcert:receiveissue',
            0,
            'u.*',
            'u.firstname ASC, u.lastname ASC, u.id ASC',
            $page * $pagesize,
            $pagesize,
            true
        );
        $counts = ['ready' => 0, 'pending' => 0, 'issued' => 0, 'revoked' => 0];
        $rows = [];
        $program = \mod_piquetcert\academic_registry::program($certificate);
        $canissue = $program ? \mod_piquetcert\academic_registry::can($program, 'issue') : false;
        $canaudit = $program ? \mod_piquetcert\academic_registry::can($program, 'audit') : false;
        $cancancel = $program ? \mod_piquetcert\academic_registry::can($program, 'cancel') : true;
        $isauto = $program ? in_array($program->kind, \mod_piquetcert\academic_registry::AUTO, true) : false;
        foreach ($students as $student) {
            $issue = issuance::existing($certificate, $student->id);
            $pending = self::pending($certificate, $student->id, $issue);
            if (!$issue && $program && !$isauto) {
                $pending[] = get_string('institutionalreleasepending', 'mod_piquetcert');
            }
            $state = $issue && !empty($issue->revokedat) ? 'revoked' :
                ($pending ? 'pending' : ($issue ? 'issued' : 'ready'));
            $counts[$state]++;
            $rows[] = [
                'userid' => $student->id, 'fullname' => fullname($student), 'email' => $student->email,
                'state' => $state, 'status' => get_string('dashboard' . $state, 'mod_piquetcert'),
                'eligible' => !$pending && (!$program || ($issue && ($canissue || $canaudit)) ||
                    (!$issue && $isauto && $canissue)),
                'issued' => (bool)$issue, 'reasons' => array_values($pending),
                'issuedate' => $issue ? userdate($issue->timecreated, get_string('strftimedate', 'langconfig')) : '—',
                'pdfurl' => (new \moodle_url('/mod/piquetcert/view.php', $base +
                    ['action' => 'viewuser', 'userid' => $student->id, 'sesskey' => sesskey()]))->out(false),
                'gradeurl' => (new \moodle_url('/mod/piquetcert/grade_student.php', $base +
                    ['userid' => $student->id]))->out(false),
                'holdurl' => $data['canconfigure'] ? (new \moodle_url('/mod/piquetcert/policy.php', $base +
                    ['action' => 'hold', 'target' => $student->id]))->out(false) : '',
                'revokeurl' => $issue && !$pending && empty($issue->revokedat) && $cancancel ?
                    (new \moodle_url($program ? '/mod/piquetcert/academic.php' : '/mod/piquetcert/revoke.php', $base + ['action' => 'cancel', 'issue' => $issue->id]))->out(false) : '',
            ];
        }
        return $data + [
            'students' => $rows, 'hasstudents' => (bool)$rows, 'total' => $total, 'pagecount' => count($rows),
            'readycount' => $counts['ready'], 'pendingcount' => $counts['pending'],
            'issuedcount' => $counts['issued'], 'revokedcount' => $counts['revoked'],
            'pagination' => $OUTPUT->paging_bar(
                $total,
                $page,
                $pagesize,
                new \moodle_url('/mod/piquetcert/view.php', $base + ['tab' => 'manage'])
            ),
        ];
    }

    private static function pending($certificate, int $userid, $issue, ?array $requirements = null): array {
        if ($issue && ($document = \mod_piquetcert\academic_registry::for_issue((int)$issue->id)) && $document->status !== 'issued') {
            return [get_string('academicstatus_' . $document->status, 'mod_piquetcert')];
        }
        try {
            issuance::require_recipient($certificate, $userid);
            if (\mod_piquetcert\security::held((int)$certificate->id, $userid)) {
                return [get_string('securityheld', 'mod_piquetcert')];
            }
            if ($issue && !empty($issue->revokedat)) {
                return [get_string('certificaterevoked', 'mod_piquetcert')];
            }
            if ($issue) {
                return [];
            }
            if ($requirements !== null) {
                return array_values(array_map(
                    fn($check) => $check['detail'],
                    array_filter($requirements, fn($check) => $check['required'] && !$check['passed'])
                ));
            }
            return issuance::pending($certificate, $userid);
        } catch (\moodle_exception $e) {
            if ($e->errorcode !== 'recipientinvalid') {
                throw $e;
            }
            return [get_string('recipientinvalid', 'mod_piquetcert')];
        }
    }

    private static function student($certificate, $course, $cm, int $userid): array {
        global $USER;
        $issue = issuance::existing($certificate, $userid);
        $checks = [];
        try {
            $checks = issuance::requirements($certificate, $userid);
        } catch (\moodle_exception $e) {
            if ($e->errorcode !== 'recipientinvalid') {
                throw $e;
            }
        }
        $pending = self::pending($certificate, $userid, $issue, $checks);
        $program = \mod_piquetcert\academic_registry::program($certificate);
        $institutional = !$issue && $program && !in_array($program->kind, \mod_piquetcert\academic_registry::AUTO, true);
        if ($institutional) {
            $pending[] = get_string('requestinstitutionaldocument', 'mod_piquetcert');
        }
        $required = array_filter($checks, fn($check) => $check['required']);
        $met = count(array_filter($required, fn($check) => $check['passed']));
        $state = $issue && !empty($issue->revokedat) ? 'revoked' :
            ($pending ? 'pending' : ($issue ? 'issued' : 'ready'));
        $lessons = [];
        foreach (get_fast_modinfo($course)->get_instances_of('aulaonline') as $lesson) {
            if (
                $lesson->uservisible && $lesson->url &&
                    has_capability('mod/aulaonline:view', \context_module::instance($lesson->id))
            ) {
                $lessons[] = ['name' => format_string($lesson->name), 'url' => $lesson->url->out(false)];
            }
            if (count($lessons) >= 3) {
                break;
            }
        }
        return [
            'studentname' => fullname($USER), 'state' => $state,
            'institutional' => $institutional,
            'status' => $institutional ? get_string('institutionalprocessing', 'mod_piquetcert') : get_string('dashboard' . $state, 'mod_piquetcert'),
            'statetitle' => $institutional ? get_string('trackdocumentrelease', 'mod_piquetcert') : get_string('dashboardtitle' . $state, 'mod_piquetcert'),
            'statedetail' => $institutional ? get_string('institutionaldeliverydetail', 'mod_piquetcert') : get_string('dashboarddetail' . $state, 'mod_piquetcert'),
            'eligible' => !$pending && ($issue || (($program = \mod_piquetcert\academic_registry::program($certificate)) && in_array($program->kind, \mod_piquetcert\academic_registry::AUTO, true))), 'reasons' => $pending, 'haspending' => (bool)$pending,
            'requirements' => $checks, 'hasrequirements' => (bool)$checks,
            'met' => $met, 'required' => count($required), 'hasrequired' => (bool)$required,
            'progress' => $required ? (int)round(100 * $met / count($required)) : 0,
            'issued' => $issue && empty($issue->revokedat),
            'code' => $issue ? $issue->code : '',
            'issuedate' => $issue ? userdate($issue->timecreated, get_string('strftimedate', 'langconfig')) : '',
            'register' => $issue ? $issue->register_number : '',
            'verificationurl' => $issue ? (new \moodle_url('/mod/piquetcert/verify.php', ['code' => $issue->code]))->out(false) : '',
            'lessons' => $lessons, 'haslessons' => (bool)$lessons,
        ];
    }
}
