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
 * Lumen10 Certificates classes academic registry.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Institutional authority and immutable document lifecycle, independent of technical administration. */
final class academic_registry {
    public const TYPES = ['livre' => 'kind_livre', 'capacitacao' => 'kind_capacitacao', 'aperfeicoamento' => 'kind_aperfeicoamento',
        'extensao' => 'kind_extensao', 'evento' => 'kind_evento', 'lato' => 'kind_lato',
        'graduacao' => 'kind_graduacao', 'stricto' => 'kind_stricto', 'tecnico' => 'kind_tecnico',
        'basica' => 'kind_basica', 'outro' => 'kind_outro'];
    public const AUTHORITIES = ['director' => 'authority_director', 'review' => 'authority_review',
        'register' => 'authority_register', 'issue' => 'authority_issue', 'cancel' => 'authority_cancel', 'audit' => 'authority_audit'];
    public const AUTO = ['livre', 'capacitacao', 'aperfeicoamento', 'extensao', 'evento'];

    /** Return translated programme labels while preserving stored programme identifiers. */
    public static function types(): array {
        return array_map(static fn($id) => get_string($id, 'mod_piquetcert'), self::TYPES);
    }

    /** Return translated labels for the existing institutional authority identifiers. */
    public static function authorities(): array {
        return array_map(static fn($id) => get_string($id, 'mod_piquetcert'), self::AUTHORITIES);
    }

    public static function program($certificate) {
        global $DB;
        return empty($certificate->academicprogram) ? false : $DB->get_record('piquetcert_program', ['id' => $certificate->academicprogram]);
    }
    public static function configuration($p): array {
        return json_decode($p->configdata, true, 64, JSON_THROW_ON_ERROR);
    }
    public static function can($p, string $action, ?int $userid = null): bool {
        global $DB, $USER;
        $userid = $userid ?? (int)$USER->id;
        if (!$p || !isset(self::AUTHORITIES[$action]) || \core\session\manager::is_loggedinas()) {
            return false;
        }
        $context = \context_coursecat::instance($p->categoryid, IGNORE_MISSING);
        if (!$context) {
            return false;
        }
        $u = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
        return $u && !isguestuser($u) && $DB->record_exists('piquetcert_authority', ['programid' => $p->id, 'userid' => $userid, 'authority' => $action]) &&
            has_capability('mod/piquetcert:academic' . $action, $context, $userid, false);
    }
    public static function require_authority($p, string $action): void {
        if (!self::can($p, $action)) {
            throw new \moodle_exception('academicdenied', 'mod_piquetcert');
        }
    }
    public static function setup_authority($certificate): void {
        if (\core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('securityownsession', 'mod_piquetcert');
        }
        require_capability('mod/piquetcert:configurepolicy', issuance::context($certificate));
        require_capability('moodle/category:manage', \context_coursecat::instance(get_course($certificate->course)->category));
    }
    public static function nominate($certificate, int $userid, string $authority, bool $grant, string $reason): void {
        global $DB;
        self::setup_authority($certificate);
        self::reason($reason);
        $p = self::program($certificate);
        if (!$p || !isset(self::AUTHORITIES[$authority]) || !$DB->record_exists('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0])) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        if (isguestuser($DB->get_record('user', ['id' => $userid], '*', MUST_EXIST))) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        self::atomic($p, function () use ($p, $userid, $authority, $grant, $reason, $DB) {
            $tx = $DB->start_delegated_transaction();
            $short = 'l10cert_' . $authority;
            $roleid = $DB->get_field('role', 'id', ['shortname' => $short]);
            if ($roleid && $DB->record_exists_select('role_capabilities', 'roleid=? AND capability<>? AND permission<>0', [$roleid, 'mod/piquetcert:academic' . $authority])) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            if (!$roleid) {
                $roleid = create_role(
                    get_string('authorityroleprefix', 'mod_piquetcert') . self::authorities()[$authority],
                    $short,
                    get_string('authorityroledescription', 'mod_piquetcert')
                );
                set_role_contextlevels($roleid, [CONTEXT_COURSECAT]);
            }
            assign_capability('mod/piquetcert:academic' . $authority, CAP_ALLOW, $roleid, \context_system::instance()->id);
            $context = \context_coursecat::instance($p->categoryid);
            $key = ['programid' => $p->id, 'userid' => $userid, 'authority' => $authority];
            if ($grant) {
                if (!$DB->record_exists('piquetcert_authority', $key)) {
                    $DB->insert_record('piquetcert_authority', (object)($key + ['roleid' => $roleid, 'timecreated' => time()]));
                }
                role_assign($roleid, $userid, $context->id, 'mod_piquetcert', $p->id);
            } else {
                $DB->delete_records('piquetcert_authority', $key);
                role_unassign($roleid, $userid, $context->id, 'mod_piquetcert', $p->id);
            }
            self::audit($p, $grant ? 'authority_granted' : 'authority_revoked', $userid, 0, 0, '', '', ['authority' => $authority, 'reason' => $reason]);
            $tx->allow_commit();
        });
    }
    public static function reason(string $reason): void {
        if (\core_text::strlen(trim($reason)) < 10 || \core_text::strlen($reason) > 2000) {
            throw new \moodle_exception('securityreason', 'mod_piquetcert');
        }
    }
    public static function create_program($certificate, array $data): int {
        global $DB, $USER;
        self::setup_authority($certificate);
        self::reason($data['reason'] ?? '');
        [$kind, $categoryid, $config, $key] = self::program_data($data);
        $category = $DB->get_record('course_categories', ['id' => get_course($certificate->course)->category], '*', MUST_EXIST);
        if (
            !in_array((string)$categoryid, explode('/', trim($category->path, '/')), true) ||
                !empty($certificate->academicprogram) || $DB->record_exists('piquetcert_issues', ['piquetcertid' => $certificate->id])
        ) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $id = self::atomic((object)['id' => 'new:' . $key], function () use ($key, $categoryid, $kind, $config, $USER, $DB, $data) {
            $p = $DB->get_record('piquetcert_program', ['formationkey' => $key]);
            if ($p) {
                throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
            }
            $p = (object)['categoryid' => $categoryid, 'formationkey' => $key, 'kind' => $kind, 'name' => $config['name'],
                'configdata' => json_encode($config, JSON_UNESCAPED_UNICODE), 'enabled' => 0, 'revision' => 1,
                'createdby' => $USER->id, 'timecreated' => time(), 'timemodified' => time()];
            $p->id = $DB->insert_record('piquetcert_program', $p);
            self::audit($p, 'program_created', 0, 0, 0, '', 'disabled', ['reason' => $data['reason']]);
            return (int)$p->id;
        });
        self::bind($certificate, $id, $data['reason']);
        return $id;
    }
    private static function program_data(array $data): array {
        global $DB;
        $kind = $data['kind'] ?? '';
        $categoryid = (int)($data['categoryid'] ?? 0);
        if (!isset(self::TYPES[$kind]) || !$DB->record_exists('course_categories', ['id' => $categoryid])) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        require_capability('moodle/category:manage', \context_coursecat::instance($categoryid));
        $config = [];
        foreach (['institution', 'institutionid', 'cohort', 'name'] as $field) {
            $v = trim((string)($data[$field] ?? ''));
            if ($v === '' || \core_text::strlen($v) > 255) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            $config[$field] = $v;
        }
        $config['accreditation'] = trim((string)($data['accreditation'] ?? ''));
        $config['partners'] = trim((string)($data['partners'] ?? ''));
        $config['partnershipmode'] = $config['partners'] === '' ? 'none' : ($data['partnershipmode'] ?? 'administrative');
        if (!in_array($config['partnershipmode'], ['none', 'administrative', 'joint_credited'], true)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $config['gradesrequired'] = in_array($kind, self::AUTO, true) ? (int)($data['gradesrequired'] ?? 1) : 1;
        if (!in_array($config['gradesrequired'], [0, 1], true)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $hours = str_replace(',', '.', trim((string)($data['hours'] ?? 0)));
        if (!is_numeric($hours)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $config['hours'] = (float)$hours;
        $config['start'] = (int)($data['start'] ?? 0);
        $config['end'] = (int)($data['end'] ?? 0);
        if (
            !is_finite($config['hours']) || $config['hours'] <= 0 || $config['hours'] > 100000 ||
                $config['start'] <= 0 || $config['end'] < $config['start'] ||
                ($kind === 'lato' && ($config['hours'] < 360 || \core_text::strlen($config['accreditation']) < 10))
        ) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $identity = preg_replace('/[^\p{L}\p{N}]/u', '', \core_text::strtolower($config['institutionid']));
        $key = hash('sha256', $identity . ':' . $categoryid . ':' . \core_text::strtolower(trim($config['cohort'])));
        return [$kind, $categoryid, $config, $key];
    }
    public static function edit_program($certificate, array $data): void {
        global $DB;
        self::setup_authority($certificate);
        self::reason($data['reason'] ?? '');
        $p = self::program($certificate);
        [$kind, $categoryid, $config, $key] = self::program_data($data);
        if (!$p || (int)$p->categoryid !== $categoryid) {
            throw new \moodle_exception('academicimmutable', 'mod_piquetcert');
        }
        self::atomic($p, function () use ($p, $kind, $config, $key, $data, $DB) {
            $p = $DB->get_record('piquetcert_program', ['id' => $p->id], '*', MUST_EXIST);
            if (
                $p->enabled || $DB->record_exists('piquetcert_document', ['programid' => $p->id]) ||
                    $DB->record_exists_sql('SELECT i.id FROM {piquetcert_issues} i JOIN {piquetcert} c ON c.id=i.piquetcertid WHERE c.academicprogram=?', [$p->id]) ||
                    $DB->record_exists('piquetcert_request', ['programid' => $p->id]) ||
                    $DB->record_exists_select('piquetcert_program', 'formationkey=? AND id<>?', [$key, $p->id])
            ) {
                throw new \moodle_exception('academicimmutable', 'mod_piquetcert');
            }
            $p->name = $config['name'];
            $p->kind = $kind;
            $p->configdata = json_encode($config, JSON_UNESCAPED_UNICODE);
            $p->formationkey = $key;
            $p->revision++;
            $p->timemodified = time();
            $DB->update_record('piquetcert_program', $p);
            self::audit($p, 'program_draft_updated', 0, 0, 0, 'disabled', 'disabled', ['reason' => $data['reason'], 'revision' => $p->revision]);
        });
    }
    public static function bind($certificate, int $programid, string $reason): void {
        global $DB;
        self::setup_authority($certificate);
        self::reason($reason);
        $p = $DB->get_record('piquetcert_program', ['id' => $programid], '*', MUST_EXIST);
        $current = (int)$DB->get_field('piquetcert', 'academicprogram', ['id' => $certificate->id]);
        if ($current && $current !== $programid) {
            throw new \moodle_exception('academicimmutable', 'mod_piquetcert');
        }
        $category = $DB->get_record('course_categories', ['id' => get_course($certificate->course)->category], '*', MUST_EXIST);
        if (
            !in_array((string)$p->categoryid, explode('/', trim($category->path, '/')), true) ||
                $DB->record_exists('piquetcert_issues', ['piquetcertid' => $certificate->id]) ||
                $DB->record_exists('piquetcert_request', ['piquetcertid' => $certificate->id])
        ) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $bindinglock = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock('issue:' . $certificate->id, 20);
        if (!$bindinglock) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            self::atomic($p, function () use ($p, $certificate, $programid, $reason, $DB) {
                $current = (int)$DB->get_field('piquetcert', 'academicprogram', ['id' => $certificate->id]);
                if (
                    ($current && $current !== $programid) || $DB->record_exists('piquetcert_issues', ['piquetcertid' => $certificate->id]) ||
                        $DB->record_exists('piquetcert_request', ['piquetcertid' => $certificate->id])
                ) {
                    throw new \moodle_exception('academicimmutable', 'mod_piquetcert');
                }
                $DB->set_field('piquetcert', 'academicprogram', $programid, ['id' => $certificate->id]);
                $certificate->academicprogram = $programid;
                self::audit($p, 'activity_bound', 0, 0, 0, '', '', ['certificateid' => $certificate->id, 'reason' => $reason]);
            });
        } finally {
            $bindinglock->release();
        }
    }
    public static function enable($certificate, bool $enabled, string $reason, ?string $expectedpolicy = null, ?int $expectedrevision = null): void {
        global $DB;
        self::reason($reason);
        $p = self::program($certificate);
        self::require_authority($p, 'director');
        self::atomic($p, function () use ($certificate, $p, $enabled, $reason, $expectedpolicy, $expectedrevision, $DB) {
            $p = $DB->get_record('piquetcert_program', ['id' => $p->id], '*', MUST_EXIST);
            self::require_authority($p, 'director');
            $current = $DB->get_record('piquetcert', ['id' => $certificate->id], '*', MUST_EXIST);
            if (
                ($expectedpolicy !== null && !hash_equals($expectedpolicy, hash('sha256', $current->certpolicy ?? ''))) ||
                    ($expectedrevision !== null && $expectedrevision !== (int)$p->revision)
            ) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            if ($enabled && !certification_policy::decode($current)) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            if ($enabled) {
                $config = self::configuration($p);
                $config['approvedpolicies'][(string)$current->id] = hash('sha256', $current->certpolicy);
                $DB->set_field('piquetcert_program', 'configdata', json_encode($config, JSON_UNESCAPED_UNICODE), ['id' => $p->id]);
            }
            $DB->set_field('piquetcert_program', 'enabled', (int)$enabled, ['id' => $p->id]);
            self::audit($p, $enabled ? 'program_approved' : 'program_suspended', 0, 0, 0, (string)$p->enabled, (string)(int)$enabled, ['reason' => $reason]);
        });
    }
    public static function document($certificate, int $userid) {
        global $DB;
        $p = self::program($certificate);
        return $p ? $DB->get_record_sql('SELECT * FROM {piquetcert_document} WHERE programid=? AND userid=? ORDER BY via DESC', [$p->id, $userid], IGNORE_MULTIPLE) : false;
    }
    public static function for_issue(int $issueid) {
        global $DB;
        return $DB->get_record('piquetcert_document', ['issueid' => $issueid]);
    }
    public static function pending($certificate, int $userid): array {
        $p = self::program($certificate);
        if (!$p) {
            return [get_string('academicunconfigured', 'mod_piquetcert')];
        }
        if (!$p->enabled) {
            return [get_string('academicsuspended', 'mod_piquetcert')];
        }
        $config = self::configuration($p);
        if (!hash_equals($config['approvedpolicies'][(string)$certificate->id] ?? '', hash('sha256', $certificate->certpolicy ?? ''))) {
            return [get_string('academicsuspended', 'mod_piquetcert')];
        }
        if ($config['end'] > time()) {
            return [get_string('academicperiod', 'mod_piquetcert')];
        }
        $policy = certification_policy::decode($certificate);
        if ($policy) {
            foreach ($policy['courses'] as $courseid) {
                $category = \core_course_category::get(get_course($courseid)->category, IGNORE_MISSING);
                if (!$category || !in_array((string)$p->categoryid, explode('/', trim($category->path, '/')), true)) {
                    return [get_string('academicinvalid', 'mod_piquetcert')];
                }
            }
        }
        return [];
    }
    public static function authorize_creation($certificate, int $userid): void {
        global $USER;
        $p = self::program($certificate);
        if (!$p || !in_array($p->kind, self::AUTO, true)) {
            throw new \moodle_exception('academicinstitutional', 'mod_piquetcert');
        }
        if (self::pending($certificate, $userid)) {
            throw new \moodle_exception('issuancepending', 'mod_piquetcert');
        }
        if ((int)$USER->id !== $userid) {
            self::require_authority($p, 'issue');
        }
        // A second original cannot be created, even after cancellation or from another activity.
        if (self::document($certificate, $userid)) {
            throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
        }
    }
    public static function request($certificate, int $userid, string $kind, string $reason): int {
        global $DB, $USER;
        self::reason($reason);
        if ((int)$USER->id !== $userid || \core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('academicdenied', 'mod_piquetcert');
        }
        $p = self::program($certificate);
        if (!$p || !$p->enabled || !in_array($kind, ['original', 'reissue'], true)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $old = self::document($certificate, $userid);
        if ($kind === 'original') {
            issuance::require_recipient($certificate, $userid);
            if ($old || in_array($p->kind, self::AUTO, true) || issuance::pending($certificate, $userid)) {
                throw new \moodle_exception('issuancepending', 'mod_piquetcert');
            }
        } else if (!$old || !in_array($old->status, ['issued', 'cancelled', 'substituted'], true)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        return self::atomic($p, function () use ($p, $certificate, $userid, $kind, $reason, $old, $DB) {
            $existing = $DB->get_record_select('piquetcert_request', "programid=? AND userid=? AND status IN ('requested','reviewing','approved','registered')", [$p->id, $userid]);
            if ($existing) {
                return (int)$existing->id;
            }
            $r = (object)['programid' => $p->id, 'userid' => $userid, 'piquetcertid' => $certificate->id, 'kind' => $kind, 'status' => 'requested',
                'previousissueid' => $old ? $old->issueid : 0, 'issueid' => 0, 'reason' => $reason, 'decision' => '', 'metadata' => '{}',
                'reviewedby' => 0, 'registeredby' => 0, 'registeredat' => 0, 'timecreated' => time(), 'timemodified' => time()];
            $r->id = $DB->insert_record('piquetcert_request', $r);
            self::audit($p, 'certificate_requested', $userid, $r->id, 0, '', 'requested', ['kind' => $kind]);
            return (int)$r->id;
        });
    }
    public static function decide(int $requestid, string $status, string $reason): void {
        global $DB, $USER;
        self::reason($reason);
        $r = $DB->get_record('piquetcert_request', ['id' => $requestid], '*', MUST_EXIST);
        $p = $DB->get_record('piquetcert_program', ['id' => $r->programid], '*', MUST_EXIST);
        self::require_authority($p, 'review');
        if ((int)$r->userid === (int)$USER->id) {
            throw new \moodle_exception('academicdenied', 'mod_piquetcert');
        }
        self::atomic($p, function () use ($p, $r, $status, $reason, $DB, $USER) {
            self::require_authority($p, 'review');
            $r = $DB->get_record('piquetcert_request', ['id' => $r->id], '*', MUST_EXIST);
            $allowed = ['requested' => ['reviewing', 'denied'], 'reviewing' => ['approved', 'denied']];
            if (!in_array($status, $allowed[$r->status] ?? [], true)) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            $old = $r->status;
            $r->status = $status;
            $r->decision = $reason;
            $r->reviewedby = $USER->id;
            $r->timemodified = time();
            $DB->update_record('piquetcert_request', $r);
            self::audit($p, 'request_' . $status, $r->userid, $r->id, 0, $old, $status, ['reason' => $reason]);
        });
    }
    public static function register(int $requestid, array $metadata): void {
        global $DB, $USER;
        $r = $DB->get_record('piquetcert_request', ['id' => $requestid], '*', MUST_EXIST);
        $p = $DB->get_record('piquetcert_program', ['id' => $r->programid], '*', MUST_EXIST);
        self::require_authority($p, 'register');
        if ((int)$r->userid === (int)$USER->id) {
            throw new \moodle_exception('academicdenied', 'mod_piquetcert');
        }
        foreach (['number', 'book', 'page', 'signers', 'completion', 'faculty', 'verification', 'reason'] as $k) {
            if (!is_string($metadata[$k] ?? null) || trim($metadata[$k]) === '' || strlen($metadata[$k]) > 10000) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
        }
        self::reason($metadata['reason']);
        if (
            !preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/D', trim($metadata['completion']), $date) ||
                !checkdate((int)$date[2], (int)$date[1], (int)$date[3])
        ) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $completed = make_timestamp((int)$date[3], (int)$date[2], (int)$date[1]);
        if ($completed > time() || $completed < usergetmidnight((int)self::configuration($p)['start'])) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        if ((string)($metadata['checked'] ?? '') !== '1' || (string)($metadata['signedchecked'] ?? '') !== '1') {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        if ((self::configuration($p)['partnershipmode'] ?? 'none') === 'joint_credited' && \core_text::strlen(trim($metadata['partnerregistrations'] ?? '')) < 10) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        // Serialise reservations across programmes of the same institution, through commit.
        $reservation = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock('academic-registration', 20);
        if (!$reservation) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            self::atomic($p, function () use ($r, $p, $metadata, $DB, $USER) {
                        self::require_authority($p, 'register');
                        $r = $DB->get_record('piquetcert_request', ['id' => $r->id], '*', MUST_EXIST);
                if ($r->status !== 'approved') {
                    throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
                }
                $institutionid = preg_replace('/[^\p{L}\p{N}]/u', '', \core_text::strtolower(self::configuration($p)['institutionid']));
                $number = hash('sha256', $institutionid . ':' . trim($metadata['number']));
                if ($DB->record_exists('piquetcert_document', ['registrationkey' => $number])) {
                    throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
                }
                // A registered request reserves its number before an official document exists.
                // Include issued requests so concurrent publication cannot leave a gap between checks.
                if ($DB->record_exists('piquetcert_request', ['registrationkey' => $number])) {
                    throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
                }
                // A nullable UNIQUE column also rejects duplicate reservations at the database boundary.
                $r->registrationkey = $number;
                $r->metadata = json_encode(array_replace($metadata, ['registrationkey' => $number, 'validationcode' => self::code()]), JSON_UNESCAPED_UNICODE);
                $r->status = 'registered';
                $r->registeredby = $USER->id;
                $r->registeredat = time();
                $r->timemodified = time();
                $DB->update_record('piquetcert_request', $r);
                self::audit($p, 'certificate_registered', $r->userid, $r->id, 0, 'approved', 'registered', ['registration' => $metadata['number']]);
            });
        } finally {
            $reservation->release();
        }
    }
    public static function publish(int $requestid, int $certdraft, int $transcriptdraft): int {
        global $DB, $USER;
        $r = $DB->get_record('piquetcert_request', ['id' => $requestid], '*', MUST_EXIST);
        $p = $DB->get_record('piquetcert_program', ['id' => $r->programid], '*', MUST_EXIST);
        self::require_authority($p, 'issue');
        if ((int)$r->userid === (int)$USER->id || in_array($p->kind, ['graduacao', 'stricto', 'tecnico', 'basica', 'outro'], true)) {
            throw new \moodle_exception('academicexternal', 'mod_piquetcert');
        }
        if ($r->status === 'issued') {
            return (int)$r->issueid;
        }
        $certificate = $DB->get_record('piquetcert', ['id' => $r->piquetcertid], '*', MUST_EXIST);
        $files = [];
        foreach (['certificate.pdf' => $certdraft, 'transcript.pdf' => $transcriptdraft] as $name => $draft) {
            $items = get_file_storage()->get_area_files(\context_user::instance($USER->id)->id, 'user', 'draft', $draft, 'id', false);
            if (count($items) !== 1) {
                throw new \moodle_exception('academicfiles', 'mod_piquetcert');
            }
            $f = reset($items);if ($f->get_filesize() > 20971520 || $f->get_mimetype() !== 'application/pdf' || !str_starts_with($f->get_content(), '%PDF-')) {
                throw new \moodle_exception('academicfiles', 'mod_piquetcert');
            }$files[$name] = $f;
        }
        return self::atomic($p, function () use ($p, $r, $certificate, $files, $DB, $USER) {
            self::require_authority($p, 'issue');
            $r = $DB->get_record('piquetcert_request', ['id' => $r->id], '*', MUST_EXIST);
            if ($r->status === 'issued') {
                return (int)$r->issueid;
            }
            if (
                $r->status !== 'registered' || !$DB->get_field('piquetcert_program', 'enabled', ['id' => $p->id]) ||
                    (int)$certificate->academicprogram !== (int)$p->id
            ) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            security::require_clear((int)$certificate->id, (int)$r->userid);
            if ($r->kind === 'original') {
                issuance::require_recipient($certificate, (int)$r->userid);
                if (issuance::pending($certificate, (int)$r->userid)) {
                    throw new \moodle_exception('issuancepending', 'mod_piquetcert');
                }
            }
            $old = self::document($certificate, (int)$r->userid);
            if (($r->kind === 'original' && $old) || ($r->kind === 'reissue' && (!$old || (int)$old->issueid !== (int)$r->previousissueid))) {
                throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
            }
            $metadata = json_decode($r->metadata, true, 64, JSON_THROW_ON_ERROR);
            if ($DB->record_exists('piquetcert_document', ['registrationkey' => $metadata['registrationkey']])) {
                throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
            }
            $tx = $DB->start_delegated_transaction();
            $student = $DB->get_record('user', ['id' => $r->userid], '*', MUST_EXIST);
            $config = self::configuration($p);
            $checks = $r->kind === 'reissue'
                ? (json_decode($DB->get_field('piquetcert_issues', 'snapshotdata', ['id' => $old->issueid]), true, 64, JSON_THROW_ON_ERROR)['evidence'] ?? [])
                : certification_policy::requirements($certificate, (int)$r->userid, true);
            if ($r->kind === 'original' && array_filter($checks, fn($c)=>$c['required'] && !$c['passed'])) {
                throw new \moodle_exception('issuancepending', 'mod_piquetcert');
            }
            $snapshot = ['studentname' => fullname($student), 'coursename' => $p->name, 'institution' => $config['institution'],
                'program' => (array)$p, 'academicprogram' => (array)$p, 'registry' => $metadata, 'evidence' => $checks, 'previousissueid' => $old ? (int)$old->issueid : 0,
                'actorid' => $USER->id, 'checkedat' => time()];
            $issue = (object)['piquetcertid' => $certificate->id, 'userid' => $r->userid, 'code' => $metadata['validationcode'],
                'register_number' => 1 + (int)$DB->get_field_sql('SELECT MAX(register_number) FROM {piquetcert_issues} WHERE piquetcertid=?', [$certificate->id]),
                'timecreated' => time(), 'revokedat' => 0, 'snapshotdata' => json_encode($snapshot, JSON_UNESCAPED_UNICODE)];
            $issue->id = $DB->insert_record('piquetcert_issues', $issue);
            foreach ($files as $name => $f) {
                self::store($issue, $name, $f->get_content());
            }
            $doc = (object)['programid' => $p->id, 'userid' => $r->userid, 'issueid' => $issue->id, 'via' => $old ? (int)$old->via + 1 : 1,
                'previousissueid' => $old ? $old->issueid : 0, 'status' => 'issued', 'metadata' => $r->metadata, 'registrationkey' => $metadata['registrationkey'],
                'certificatehash' => hash('sha256', $files['certificate.pdf']->get_content()), 'transcripthash' => hash('sha256', $files['transcript.pdf']->get_content()),
                'createdby' => $USER->id, 'registeredby' => $r->registeredby, 'issuedat' => time()];
            $DB->insert_record('piquetcert_document', $doc);
            if ($old) {
                $DB->set_field('piquetcert_document', 'status', 'substituted', ['id' => $old->id]);
            }
            $r->status = 'issued';
            $r->issueid = $issue->id;
            $r->timemodified = time();
            $DB->update_record('piquetcert_request', $r);
            self::audit($p, 'certificate_issued', $r->userid, $r->id, $issue->id, 'registered', 'issued', ['via' => $doc->via, 'previous' => $doc->previousissueid, 'sha256' => $doc->certificatehash]);
            $tx->allow_commit();
            return (int)$issue->id;
        });
    }
    public static function code(): string {
        $h = bin2hex(random_bytes(16));
        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-' . substr($h, 12, 4) . '-' . substr($h, 16, 4) . '-' . substr($h, 20);
    }
    public static function store($issue, string $name, string $bytes): \stored_file {
        $fs = get_file_storage();
        $context = \context_system::instance();
        if ($fs->get_file($context->id, 'mod_piquetcert', 'official', $issue->id, '/', $name)) {
            throw new \moodle_exception('academicimmutable', 'mod_piquetcert');
        }
        return $fs->create_file_from_string(['contextid' => $context->id, 'component' => 'mod_piquetcert', 'filearea' => 'official',
            'itemid' => $issue->id, 'filepath' => '/', 'filename' => $name, 'userid' => $issue->userid, 'mimetype' => 'application/pdf'], $bytes);
    }
    public static function freeze_common($certificate, $issue, \stored_file $stored): void {
        global $DB, $USER;
        $p = self::program($certificate);
        if (!$p || self::for_issue((int)$issue->id)) {
            return;
        }
        self::atomic($p, function () use ($p, $issue, $stored, $DB, $USER) {
            if (self::for_issue((int)$issue->id)) {
                return;
            }
            if ($DB->record_exists('piquetcert_audit', ['issueid' => $issue->id, 'action' => 'certificate_issued'])) {
                throw new \moodle_exception('academiccorrupt', 'mod_piquetcert');
            }
            $certificate = $DB->get_record('piquetcert', ['id' => $issue->piquetcertid], '*', MUST_EXIST);
            $freshprogram = self::program($certificate);
            if (!$freshprogram || !in_array($freshprogram->kind, self::AUTO, true)) {
                throw new \moodle_exception('academicinstitutional', 'mod_piquetcert');
            }
            issuance::require_recipient($certificate, (int)$issue->userid);
            security::require_clear((int)$certificate->id, (int)$issue->userid);
            if ((int)$USER->id !== (int)$issue->userid) {
                self::require_authority($p, 'issue');
            }
            $checks = certification_policy::requirements($certificate, (int)$issue->userid, true);
            if (self::pending($certificate, (int)$issue->userid) || array_filter($checks, fn($c)=>$c['required'] && !$c['passed'])) {
                throw new \moodle_exception('issuancepending', 'mod_piquetcert');
            }
            if ($DB->record_exists('piquetcert_document', ['programid' => $p->id, 'userid' => $issue->userid])) {
                throw new \moodle_exception('academicduplicate', 'mod_piquetcert');
            }
            $tx = $DB->start_delegated_transaction();
            $bytes = $stored->get_content();
            self::store($issue, 'certificate.pdf', $bytes);
            $DB->insert_record('piquetcert_document', (object)['programid' => $p->id, 'userid' => $issue->userid, 'issueid' => $issue->id,
                'via' => 1, 'previousissueid' => 0, 'status' => 'issued', 'metadata' => '{}', 'registrationkey' => null,
                'certificatehash' => hash('sha256', $bytes), 'transcripthash' => '', 'createdby' => $USER->id, 'registeredby' => 0, 'issuedat' => time()]);
            self::audit($p, 'certificate_issued', (int)$issue->userid, 0, (int)$issue->id, 'preparing', 'issued', ['sha256' => hash('sha256', $bytes)]);
            $tx->allow_commit();
        });
    }
    public static function public_valid($issue): bool {
        if (!empty($issue->revokedat) || security::held((int)$issue->piquetcertid, (int)$issue->userid)) {
            return false;
        }
        $doc = self::for_issue((int)$issue->id);
        $snapshot = json_decode($issue->snapshotdata ?? '{}', true);
        if (!$doc) {
            return empty($snapshot['academicprogram']) && empty($snapshot['program']);
        }
        if ($doc->status !== 'issued') {
            return false;
        }
        try {
            self::official_file($issue);
            if ($doc->transcripthash) {
                self::official_file($issue, 'transcript.pdf');
            }
            return true;
        } catch (\moodle_exception $e) {
            return false;
        }
    }
    public static function download_audit($issue): void {
        global $DB;
        $doc = self::for_issue((int)$issue->id);
        if ($doc) {
            $p = $DB->get_record('piquetcert_program', ['id' => $doc->programid], '*', MUST_EXIST);
            self::atomic($p, fn()=>self::audit($p, 'certificate_downloaded', (int)$issue->userid, 0, (int)$issue->id, 'issued', 'issued'));
        }
    }
    public static function official_file($issue, string $name = 'certificate.pdf') {
        $doc = self::for_issue((int)$issue->id);
        if (!$doc) {
            return false;
        }
        if ($doc->status !== 'issued') {
            throw new \moodle_exception('certificaterevoked', 'mod_piquetcert');
        }
        $f = get_file_storage()->get_file(\context_system::instance()->id, 'mod_piquetcert', 'official', $issue->id, '/', $name);
        $hash = $name === 'certificate.pdf' ? $doc->certificatehash : $doc->transcripthash;
        if (!$f || !$hash || !hash_equals($hash, hash('sha256', $f->get_content()))) {
            throw new \moodle_exception('academiccorrupt', 'mod_piquetcert');
        }
        return $f;
    }
    public static function archive_file($issue, string $name, string $reason): \stored_file {
        global $DB;
        self::reason($reason);
        $doc = self::for_issue((int)$issue->id);
        if (!$doc || !in_array($name, ['certificate.pdf', 'transcript.pdf'], true)) {
            throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
        }
        $p = $DB->get_record('piquetcert_program', ['id' => $doc->programid], '*', MUST_EXIST);
        return self::atomic($p, function () use ($p, $doc, $issue, $name, $reason) {
            self::require_authority($p, 'audit');
            $file = get_file_storage()->get_file(\context_system::instance()->id, 'mod_piquetcert', 'official', $issue->id, '/', $name);
            $hash = $name === 'certificate.pdf' ? $doc->certificatehash : $doc->transcripthash;
            if (!$file || !$hash || !hash_equals($hash, hash('sha256', $file->get_content()))) {
                throw new \moodle_exception('academiccorrupt', 'mod_piquetcert');
            }
            self::audit($p, 'archive_consulted', (int)$doc->userid, 0, (int)$issue->id, $doc->status, $doc->status, ['reason' => $reason, 'file' => $name]);
            return $file;
        });
    }
    public static function cancel($certificate, int $issueid, string $reason): void {
        global $DB, $USER;
        self::reason($reason);
        $p = self::program($certificate);
        self::require_authority($p, 'cancel');
        self::atomic($p, function () use ($p, $issueid, $reason, $DB, $USER) {
            self::require_authority($p, 'cancel');
            $d = $DB->get_record('piquetcert_document', ['issueid' => $issueid, 'programid' => $p->id], '*', MUST_EXIST);
            if ($d->status !== 'issued' || (int)$d->userid === (int)$USER->id) {
                throw new \moodle_exception('academicinvalid', 'mod_piquetcert');
            }
            $DB->set_field('piquetcert_document', 'status', 'cancelled', ['id' => $d->id]);
            self::audit($p, 'certificate_cancelled', (int)$d->userid, 0, $issueid, 'issued', 'cancelled', ['reason' => $reason]);
        });
    }
    public static function atomic($p, callable $fn): mixed {
        global $DB;
        return self::locked($p, function () use ($fn, $DB) {
            $tx = $DB->start_delegated_transaction();
            try {
                $result = $fn();
                $tx->allow_commit();
                return $result;
            } catch (\Throwable $e) {
                $tx->rollback($e);
            }
        });
    }
    public static function locked($p, callable $fn): mixed {
        $lock = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock('academic:' . $p->id, 20);
        if (!$lock) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            return $fn();
        } finally {
            $lock->release();
        }
    }
    public static function audit($p, string $action, int $target, int $requestid, int $issueid, string $before, string $after, array $metadata = []): void {
        global $DB, $USER;
        $lock = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock('academic-audit:' . $p->id, 20);
        if (!$lock) {
            throw new \moodle_exception('issuancebusy', 'mod_piquetcert');
        }
        try {
            $last = $DB->get_record_sql('SELECT * FROM {piquetcert_audit} WHERE programid=? ORDER BY id DESC', [$p->id], IGNORE_MULTIPLE);
            $r = (object)['programid' => $p->id, 'userid' => $USER->id, 'targetid' => $target, 'action' => $action, 'requestid' => $requestid,
                'issueid' => $issueid, 'beforestate' => $before, 'afterstate' => $after, 'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
                'prevhash' => $last ? $last->rowhash : str_repeat('0', 64), 'timecreated' => time(), 'ip' => getremoteaddr() ?: ''];
            $r->rowhash = self::audit_hash($r);
            $DB->insert_record('piquetcert_audit', $r);
        } finally {
            $lock->release();
        }
    }
    public static function audit_hash(object $row): string {
        $data = [];
        foreach ((array)$row as $key => $value) {
            if (!in_array($key, ['id', 'rowhash'], true)) {
                $data[$key] = (string)$value;
            }
        }
        ksort($data);
        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    }
    public static function verify_audit(int $programid): bool {
        global $DB;
        $previous = str_repeat('0', 64);
        $rs = $DB->get_recordset('piquetcert_audit', ['programid' => $programid], 'id ASC');
        try {
            foreach ($rs as $row) {
                if (!hash_equals($previous, $row->prevhash) || !hash_equals($row->rowhash, self::audit_hash($row))) {
                    return false;
                }
                $previous = $row->rowhash;
            }return true;
        } finally {
            $rs->close();
        }
    }
}
