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
 * Lumen10 Certificates classes registry schema.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** Shared additive schema for installation and upgrades. No academic records are migrated or authorised. */
final class registry_schema {
    public static function definitions(): array {
        return [
            'piquetcert_program' => ['ints' => ['categoryid', 'enabled', 'revision', 'createdby', 'timecreated', 'timemodified'],
                'chars' => ['formationkey' => 64, 'kind' => 30, 'name' => 255], 'texts' => ['configdata'],
                'unique' => [['formationkey']]],
            'piquetcert_authority' => ['ints' => ['programid', 'userid', 'roleid', 'timecreated'],
                'chars' => ['authority' => 30], 'unique' => [['programid', 'userid', 'authority']]],
            'piquetcert_request' => ['ints' => ['programid', 'userid', 'piquetcertid', 'previousissueid', 'issueid', 'reviewedby', 'registeredby', 'registeredat', 'timecreated', 'timemodified'],
                'chars' => ['kind' => 20, 'status' => 20, 'registrationkey' => 64], 'texts' => ['reason', 'decision', 'metadata'],
                'nullable' => ['registrationkey'], 'unique' => [['registrationkey']],
                'indexes' => [['programid', 'userid', 'status']]],
            'piquetcert_document' => ['ints' => ['programid', 'userid', 'issueid', 'via', 'previousissueid', 'createdby', 'registeredby', 'issuedat'],
                'chars' => ['status' => 20, 'registrationkey' => 64, 'certificatehash' => 64, 'transcripthash' => 64],
                'nullable' => ['registrationkey'], 'texts' => ['metadata'], 'unique' => [['issueid'], ['programid', 'userid', 'via'], ['registrationkey']]],
            'piquetcert_audit' => ['ints' => ['programid', 'userid', 'targetid', 'requestid', 'issueid', 'timecreated'],
                'chars' => ['action' => 60, 'beforestate' => 30, 'afterstate' => 30, 'prevhash' => 64, 'rowhash' => 64, 'ip' => 45],
                'texts' => ['metadata'], 'indexes' => [['programid', 'id'], ['targetid', 'issueid']]],
        ];
    }
    public static function upgrade(): void {
        global $DB;
        $dbman = $DB->get_manager();
        $t = new \xmldb_table('piquetcert');
        $f = new \xmldb_field('academicprogram', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        if (!$dbman->field_exists($t, $f)) {
            $dbman->add_field($t, $f);
        }
        foreach (self::definitions() as $name => $spec) {
            $t = new \xmldb_table($name);
            if ($dbman->table_exists($t)) {
                continue;
            }
            $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            foreach ($spec['ints'] as $f) {
                $t->add_field($f, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            }
            foreach ($spec['chars'] as $f => $length) {
                $nullable = in_array($f, $spec['nullable'] ?? [], true);
                $t->add_field($f, XMLDB_TYPE_CHAR, (string)$length, null, $nullable ? null : XMLDB_NOTNULL, null, null);
            }
            foreach ($spec['texts'] ?? [] as $f) {
                $t->add_field($f, XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            }
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            foreach ($spec['unique'] ?? [] as $i => $fields) {
                $t->add_index('unique' . $i, XMLDB_INDEX_UNIQUE, $fields);
            }
            foreach ($spec['indexes'] ?? [] as $i => $fields) {
                $t->add_index('lookup' . $i, XMLDB_INDEX_NOTUNIQUE, $fields);
            }
            $dbman->create_table($t);
        }
    }

    /** Reserve existing official numbers without altering their metadata or authorising issuance. */
    public static function upgrade_registration_keys(): void {
        global $DB;
        $table = new \xmldb_table('piquetcert_request');
        $field = new \xmldb_field('registrationkey', XMLDB_TYPE_CHAR, '64', null, null);
        $manager = $DB->get_manager();
        $hasfield = $manager->field_exists($table, $field);
        $keys = [];
        $seen = [];
        $records = $DB->get_recordset('piquetcert_request');
        try {
            foreach ($records as $request) {
                $metadata = json_decode($request->metadata, true);
                $key = $metadata['registrationkey'] ?? null;
                if ($key === null && !$request->registeredat && !in_array($request->status, ['registered', 'issued'], true)) {
                    if ($hasfield && $request->registrationkey !== null) {
                        throw new \upgrade_exception('mod_piquetcert', 2026103100, get_string('upgraderegistrationunexpected', 'mod_piquetcert'));
                    }
                    continue;
                }
                if (
                    !is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key) || isset($seen[$key]) ||
                        ($hasfield && $request->registrationkey !== null && $request->registrationkey !== $key)
                ) {
                    throw new \upgrade_exception('mod_piquetcert', 2026103100, get_string('upgraderegistrationduplicate', 'mod_piquetcert'));
                }
                $seen[$key] = true;
                $keys[(int)$request->id] = $key;
            }
        } finally {
            $records->close();
        }
        if (!$hasfield) {
            $manager->add_field($table, $field);
        }
        $index = new \xmldb_index('unique0', XMLDB_INDEX_UNIQUE, ['registrationkey']);
        if (!$manager->index_exists($table, $index)) {
            $manager->add_index($table, $index);
        }
        $transaction = $DB->start_delegated_transaction();
        foreach ($keys as $id => $key) {
            $DB->set_field('piquetcert_request', 'registrationkey', $key, ['id' => $id]);
        }
        $transaction->allow_commit();
    }
}
