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
 * Lumen10 Certificates classes issuance.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Authorisation and eligibility are shared by individual and bulk emission. */
final class issuance {
    public static function context($certificate): \context_module {
        $cm = get_coursemodule_from_instance('piquetcert', $certificate->id, $certificate->course, false, MUST_EXIST);
        return \context_module::instance($cm->id);
    }

    public static function require_recipient($certificate, int $userid): void {
        global $DB;
        $context = self::context($certificate);
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
        if (
            !$DB->get_field('modules', 'visible', ['name' => 'piquetcert']) || !$user || isguestuser($user) || !is_enrolled($context, $userid, '', true) ||
                !has_capability('mod/piquetcert:receiveissue', $context, $userid)
        ) {
            throw new \moodle_exception('recipientinvalid', 'mod_piquetcert');
        }
        if (
            !get_fast_modinfo($certificate->course, $userid)->get_cm($context->instanceid)->uservisible ||
                !has_capability('mod/piquetcert:view', $context, $userid)
        ) {
            throw new \moodle_exception('recipientinvalid', 'mod_piquetcert');
        }
    }

    public static function require_download($certificate, int $userid): void {
        global $USER;
        if (\core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('securityownsession', 'mod_piquetcert');
        }
        $existing = self::existing($certificate, $userid);
        if (
            $existing && !academic_registry::for_issue((int)$existing->id) && empty($certificate->academicprogram) &&
                !empty(json_decode($existing->snapshotdata ?? '{}', true)['academicprogram'])
        ) {
            throw new \moodle_exception('academicunconfigured', 'mod_piquetcert');
        }
        if ($existing && academic_registry::for_issue((int)$existing->id)) {
            require_login();
            $program = academic_registry::program($certificate);
            if ((int)$USER->id !== $userid && !academic_registry::can($program, 'issue') && !academic_registry::can($program, 'audit')) {
                throw new \moodle_exception('academicdenied', 'mod_piquetcert');
            }
            security::require_clear((int)$certificate->id, $userid);
            academic_registry::official_file($existing);
            return;
        }
        $cm = get_coursemodule_from_instance('piquetcert', $certificate->id, $certificate->course, false, MUST_EXIST);
        require_login(get_course($certificate->course), false, $cm);
        $context = self::context($certificate);
        require_capability('mod/piquetcert:view', $context);
        if ((int)$USER->id !== $userid) {
            require_capability('mod/piquetcert:manage', $context);
        }
        self::require_recipient($certificate, $userid);
        security::require_clear((int)$certificate->id, $userid);
    }

    /** Returns reasons for pending issuance; already-issued records retain their historical validity. */
    public static function pending($certificate, int $userid): array {
        $reasons = [];
        foreach (self::requirements($certificate, $userid) as $requirement) {
            if ($requirement['required'] && !$requirement['passed']) {
                $reasons[] = $requirement['detail'];
            }
        }
        return $reasons;
    }

    /** The dashboard and the issuer use exactly the same evidence and thresholds. */
    public static function requirements($certificate, int $userid): array {
        self::require_recipient($certificate, $userid);
        $checks = certification_policy::requirements($certificate, $userid);
        $pending = academic_registry::pending($certificate, $userid);
        $checks[] = certification_policy::check('academicprogram', get_string('academicportal', 'mod_piquetcert'), !$pending, '—', implode(' ', $pending));
        return $checks;
    }

    public static function existing($certificate, int $userid) {
        global $DB;
        if (!empty($certificate->academicprogram)) {
            $document = academic_registry::document($certificate, $userid);
            if ($document) {
                return $DB->get_record('piquetcert_issues', ['id' => $document->issueid]);
            }
            // Include an original whose PDF is still being prepared, across every activity bound to this program.
            return $DB->get_record_sql('SELECT i.* FROM {piquetcert_issues} i JOIN {piquetcert} c ON c.id=i.piquetcertid
                WHERE c.academicprogram=? AND i.userid=? ORDER BY i.id ASC', [$certificate->academicprogram, $userid], IGNORE_MULTIPLE);
        }
        // Preserve old codes even if an earlier version produced duplicate issue rows.
        $records = $DB->get_records(
            'piquetcert_issues',
            ['piquetcertid' => $certificate->id, 'userid' => $userid],
            'id ASC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : false;
    }

    public static function get_or_create($certificate, int $userid) {
        global $DB;
        self::require_download($certificate, $userid);
        $factory = \core\lock\lock_config::get_lock_factory('mod_piquetcert');
        $lockkey = security::lock_key((int)$certificate->id);
        $lock = $factory->get_lock($lockkey, 10);
        if (!$lock) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            // Reload the persisted rules under the same lock used by policy saves and security holds.
            $certificate = $DB->get_record('piquetcert', ['id' => $certificate->id], '*', MUST_EXIST);
            if ($lockkey !== (!empty($certificate->academicprogram) ? 'academic:' . $certificate->academicprogram : 'issue:' . $certificate->id)) {
                throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
            }
            self::require_download($certificate, $userid);
            $existing = self::existing($certificate, $userid);
            if ($existing) {
                if (!empty($existing->revokedat)) {
                    throw new \moodle_exception('certificaterevoked', 'mod_piquetcert');
                }
                return $existing;
            }
            $transaction = $DB->start_delegated_transaction();
            try {
                academic_registry::authorize_creation($certificate, $userid);
                if (\core\session\manager::is_loggedinas()) {
                    throw new \moodle_exception('securityownsession', 'mod_piquetcert');
                }
                $checks = certification_policy::requirements($certificate, $userid, true);
                if (array_filter($checks, fn($c) => $c['required'] && !$c['passed'])) {
                    throw new \moodle_exception('issuancepending', 'mod_piquetcert');
                }
                $hex = bin2hex(random_bytes(16));
                $student = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
                $snapshot = ['studentname' => fullname($student), 'coursename' => get_course($certificate->course)->fullname,
                'institution' => $certificate->institution_name, 'policy' => certification_policy::decode($certificate),
                'evidence' => $checks, 'evidencehash' => hash('sha256', json_encode($checks)),
                'actorid' => $GLOBALS['USER']->id, 'checkedat' => time()];
                require_once($GLOBALS['CFG']->dirroot . '/mod/piquetcert/lib.php');
                $transcriptcertificate = clone $certificate;
                $transcriptcertificate->source_mode = 'selected';
                $transcriptcertificate->selected_courses = implode(',', $snapshot['policy']['courses']);
                $snapshot['transcript'] = piquetcert_get_student_transcript($transcriptcertificate, $certificate->course, $userid);
                $snapshot['certificate'] = (array)$certificate;
                $program = academic_registry::program($certificate);
                $config = academic_registry::configuration($program);
                $snapshot['academicprogram'] = (array)$program;
                $snapshot['institution'] = $config['institution'];
                $snapshot['coursename'] = $program->name;
                $snapshot['certificate']['institution_name'] = $config['institution'];
                $snapshot['certificate']['institution_sub'] = academic_registry::types()[$program->kind];
                $snapshot['certificate']['custom_total_hours'] = $config['hours'];
                $snapshot['certificate']['main_title'] = get_string('certificatetitledefault', 'mod_piquetcert');
                $snapshot['certificate']['text_frente'] = get_string('institutionalcertificatebody', 'mod_piquetcert');
                foreach (['legal_accreditation', 'legal_registration_law', 'legal_declaration'] as $field) {
                    $snapshot['certificate'][$field] = '';
                }
                $snapshot['coursename'] = $program->name;
                $snapshot['certificate']['min_grade'] = $snapshot['policy']['minimum'];
                $snapshot['certificate']['min_attendance'] = $snapshot['policy']['attendancerequired'] ? $snapshot['policy']['attendancepercent'] : 0;
                $record = (object)[
                'piquetcertid' => $certificate->id, 'userid' => $userid,
                'code' => substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' .
                    substr($hex, 16, 4) . '-' . substr($hex, 20, 12),
                'register_number' => 1 + (int)$DB->get_field_sql('SELECT MAX(register_number)
                    FROM {piquetcert_issues} WHERE piquetcertid = ?', [$certificate->id]),
                'timecreated' => time(), 'revokedat' => 0, 'snapshotdata' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                ];
                $record->id = $DB->insert_record('piquetcert_issues', $record);
                security::audit($certificate, 'issued', $userid, ['issueid' => $record->id, 'evidencehash' => $snapshot['evidencehash']]);
                $transaction->allow_commit();
                return $record;
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            $lock->release();
        }
    }
}
