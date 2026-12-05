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
 * Lumen10 Certificates db upgrade.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_piquetcert_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026100101) {
        $table = new xmldb_table('piquetcert');

        // Add the legacy selected-course field.
        $field1 = new xmldb_field('selected_courses', XMLDB_TYPE_TEXT, null, null, null, null, null, 'categoryid');
        if (!$dbman->field_exists($table, $field1)) {
            $dbman->add_field($table, $field1);
        }

        // Preserve the historical exclusion default when upgrading legacy data.
        $field2 = new xmldb_field('exclude_keywords', XMLDB_TYPE_CHAR, '255', null, null, null, 'secretaria, suporte, avisos, boas-vindas, coordenação', 'selected_courses');
        if (!$dbman->field_exists($table, $field2)) {
            $dbman->add_field($table, $field2);
        }

        upgrade_mod_savepoint(true, 2026100101, 'piquetcert');
    }

    if ($oldversion < 2026100102) {
        $table = new xmldb_table('piquetcert_issues');
        foreach (
            [new xmldb_field('revokedat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0),
                new xmldb_field('snapshotdata', XMLDB_TYPE_TEXT)] as $field
        ) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026100102, 'piquetcert');
    }
    if ($oldversion < 2026100701) {
        $DB->set_field_select(
            'piquetcert',
            'frame_template',
            'institutional_blue',
            $DB->sql_like('frame_template', ':prefix'),
            ['prefix' => $DB->sql_like_escape('legal_') . '%']
        );
        upgrade_mod_savepoint(true, 2026100701, 'piquetcert');
    }
    if ($oldversion < 2026100800) {
        \mod_piquetcert\course_hours::ensure_field();
        upgrade_mod_savepoint(true, 2026100800, 'piquetcert');
    }
    if ($oldversion < 2026101201) {
        $table = new xmldb_table('piquetcert');
        $field = new xmldb_field('certpolicy', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('piquetcert_holds');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            foreach (['piquetcertid', 'userid', 'active', 'blockedby', 'timecreated', 'releasedby', 'timereleased'] as $name) {
                $table->add_field(
                    $name,
                    XMLDB_TYPE_INTEGER,
                    $name === 'active' ? '1' : '10',
                    null,
                    XMLDB_NOTNULL,
                    null,
                    $name === 'active' ? 1 : (in_array($name, ['piquetcertid', 'blockedby', 'timecreated']) ? null : 0)
                );
            }
            $table->add_field('reason', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('certificate', XMLDB_KEY_FOREIGN, ['piquetcertid'], 'piquetcert', ['id']);
            $table->add_index('recipient', XMLDB_INDEX_NOTUNIQUE, ['piquetcertid', 'userid', 'active']);
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026101201, 'piquetcert');
    }
    if ($oldversion < 2026101300) {
        \mod_piquetcert\registry_schema::upgrade();
        upgrade_mod_savepoint(true, 2026101300, 'piquetcert');
    }
    if ($oldversion < 2026103100) {
        \mod_piquetcert\registry_schema::upgrade_registration_keys();
        upgrade_mod_savepoint(true, 2026103100, 'piquetcert');
    }
    return true;
}
