<?php
// ==============================================================================
// mod_piquetcert — Upgrade script
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

function xmldb_piquetcert_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026100101) {
        $table = new xmldb_table('piquetcert');

        // Adicionar selected_courses
        $field1 = new xmldb_field('selected_courses', XMLDB_TYPE_TEXT, null, null, null, null, null, 'categoryid');
        if (!$dbman->field_exists($table, $field1)) {
            $dbman->add_field($table, $field1);
        }

        // Adicionar exclude_keywords
        $field2 = new xmldb_field('exclude_keywords', XMLDB_TYPE_CHAR, '255', null, null, null, 'secretaria, suporte, avisos, boas-vindas, coordenação', 'selected_courses');
        if (!$dbman->field_exists($table, $field2)) {
            $dbman->add_field($table, $field2);
        }

        upgrade_mod_savepoint(true, 2026100101, 'piquetcert');
    }

    if ($oldversion < 2026100102) {
        $table = new xmldb_table('piquetcert_issues');
        foreach ([new xmldb_field('revokedat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0),
                new xmldb_field('snapshotdata', XMLDB_TYPE_TEXT)] as $field) {
            if (!$dbman->field_exists($table, $field)) { $dbman->add_field($table, $field); }
        }
        upgrade_mod_savepoint(true, 2026100102, 'piquetcert');
    }
    if ($oldversion < 2026100701) {
        $DB->set_field_select('piquetcert', 'frame_template', 'institutional_blue',
            $DB->sql_like('frame_template', ':prefix'), ['prefix' => $DB->sql_like_escape('legal_') . '%']);
        upgrade_mod_savepoint(true, 2026100701, 'piquetcert');
    }
    if ($oldversion < 2026100800) {
        \mod_piquetcert\course_hours::ensure_field();
        upgrade_mod_savepoint(true, 2026100800, 'piquetcert');
    }
    if ($oldversion < 2026101201) {
        $table = new xmldb_table('piquetcert');
        $field = new xmldb_field('certpolicy', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $field)) { $dbman->add_field($table, $field); }
        $table = new xmldb_table('piquetcert_holds');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            foreach (['piquetcertid', 'userid', 'active', 'blockedby', 'timecreated', 'releasedby', 'timereleased'] as $name) {
                $table->add_field($name, XMLDB_TYPE_INTEGER, $name === 'active' ? '1' : '10', null, XMLDB_NOTNULL, null,
                    $name === 'active' ? 1 : (in_array($name, ['piquetcertid', 'blockedby', 'timecreated']) ? null : 0));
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
