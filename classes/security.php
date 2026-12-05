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
 * Lumen10 Certificates classes security.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Security holds share the issuance lock: a hold and an issue cannot silently race. */
final class security {
    public static function require_manager($certificate): void {
        if (\core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('securityownsession', 'mod_piquetcert');
        }
        if (!academic_registry::can(academic_registry::program($certificate), 'director')) {
            require_capability('mod/piquetcert:configurepolicy', issuance::context($certificate));
        }
    }
    public static function held(int $certificateid, int $userid): bool {
        global $DB;
        $program = $DB->get_field('piquetcert', 'academicprogram', ['id' => $certificateid]);
        if ($program) {
            return $DB->record_exists_sql('SELECT h.id FROM {piquetcert_holds} h JOIN {piquetcert} c ON c.id=h.piquetcertid
                WHERE c.academicprogram=? AND h.active=1 AND (h.userid=0 OR h.userid=?)', [$program, $userid]);
        }
        return $DB->record_exists_select(
            'piquetcert_holds',
            'piquetcertid=? AND active=1 AND (userid=0 OR userid=?)',
            [$certificateid, $userid]
        );
    }
    public static function require_clear(int $certificateid, int $userid): void {
        global $DB;
        if (self::held($certificateid, $userid)) {
            throw new \moodle_exception('securityheld', 'mod_piquetcert');
        }
        if ($DB->record_exists_select('piquetcert_issues', 'piquetcertid=? AND userid=? AND revokedat>0', [$certificateid, $userid])) {
            throw new \moodle_exception('certificaterevoked', 'mod_piquetcert');
        }
    }
    public static function locked(int $id, callable $callback): mixed {
        $lock = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock(self::lock_key($id), 15);
        if (!$lock) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }
    public static function lock_key(int $id): string {
        global $DB;
        $program = $DB->get_field('piquetcert', 'academicprogram', ['id' => $id]);
        return $program ? 'academic:' . $program : 'issue:' . $id;
    }
    public static function audit($certificate, string $action, int $userid = 0, array $data = []): void {
        if ($program = academic_registry::program($certificate)) {
            academic_registry::audit($program, $action, $userid, 0, (int)($data['issueid'] ?? 0), '', '', $data);
        }
        \mod_piquetcert\event\security_changed::create(['context' => issuance::context($certificate),
            'objectid' => $certificate->id, 'relateduserid' => $userid ?: null,
            'other' => ['action' => $action] + $data])->trigger();
    }
    public static function hold($certificate, int $userid, string $reason): int {
        global $DB, $USER;
        self::require_manager($certificate);
        if (\core_text::strlen(trim($reason)) < 10 || \core_text::strlen($reason) > 2000) {
            throw new \moodle_exception('securityreason', 'mod_piquetcert');
        }
        if (
            $userid && (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 0]) ||
                (!is_enrolled(issuance::context($certificate), $userid) &&
                !$DB->record_exists('piquetcert_issues', ['piquetcertid' => $certificate->id, 'userid' => $userid])))
        ) {
            throw new \moodle_exception('recipientinvalid', 'mod_piquetcert');
        }
        return self::locked((int)$certificate->id, function () use ($certificate, $userid, $reason, $DB, $USER) {
            $tx = $DB->start_delegated_transaction();
            try {
                if ($DB->record_exists('piquetcert_holds', ['piquetcertid' => $certificate->id, 'userid' => $userid, 'active' => 1])) {
                    throw new \moodle_exception('securityalreadyheld', 'mod_piquetcert');
                }
                $id = $DB->insert_record('piquetcert_holds', (object)['piquetcertid' => $certificate->id, 'userid' => $userid,
                    'active' => 1, 'reason' => trim($reason), 'blockedby' => $USER->id, 'timecreated' => time(),
                    'releasedby' => 0, 'timereleased' => 0]);
                self::audit($certificate, 'blocked', $userid, ['holdid' => $id]);
                $tx->allow_commit();
                return $id;
            } catch (\Throwable $e) {
                $tx->rollback($e);
            }
        });
    }
    public static function release($certificate, int $holdid, string $reason): void {
        global $DB, $USER;
        self::require_manager($certificate);
        if (\core_text::strlen(trim($reason)) < 10 || \core_text::strlen($reason) > 2000) {
            throw new \moodle_exception('securityreason', 'mod_piquetcert');
        }
        self::locked((int)$certificate->id, function () use ($certificate, $holdid, $reason, $DB, $USER) {
            $tx = $DB->start_delegated_transaction();
            try {
                $hold = $DB->get_record('piquetcert_holds', ['id' => $holdid, 'piquetcertid' => $certificate->id, 'active' => 1], '*', MUST_EXIST);
                $hold->active = 0;
                $hold->releasedby = $USER->id;
                $hold->timereleased = time();
                $hold->reason .= "\n\n" . get_string('holdreleaseprefix', 'mod_piquetcert') . trim($reason);
                $DB->update_record('piquetcert_holds', $hold);
                self::audit($certificate, 'released', (int)$hold->userid, ['holdid' => $holdid]);
                $tx->allow_commit();
            } catch (\Throwable $e) {
                $tx->rollback($e);
            }
        });
    }
}
