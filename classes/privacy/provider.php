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
 * Lumen10 Certificates classes privacy provider.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\privacy;
defined('MOODLE_INTERNAL') || die();

final class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\core_userlist_provider, \core_privacy\local\request\plugin\provider {
    public static function get_metadata(\core_privacy\local\metadata\collection $collection): \core_privacy\local\metadata\collection {
        foreach (
            ['piquetcert_program' => ['createdby', 'configdata'], 'piquetcert_authority' => ['userid', 'authority', 'timecreated'],
                'piquetcert_request' => ['userid', 'reason', 'decision', 'metadata', 'reviewedby', 'registeredby'],
                'piquetcert_document' => ['userid', 'metadata', 'createdby', 'registeredby'],
                'piquetcert_audit' => ['userid', 'targetid', 'metadata', 'ip', 'timecreated']] as $table => $fields
        ) {
            $collection->add_database_table($table, array_fill_keys($fields, 'privacy:records'), 'privacy:records');
        }
        $collection->add_database_table('piquetcert_issues', ['userid' => 'privacy:userid',
            'code' => 'privacy:code', 'snapshotdata' => 'privacy:records', 'timecreated' => 'privacy:records',
            'revokedat' => 'privacy:records', 'register_number' => 'privacy:records'], 'privacy:records');
        $collection->add_database_table('piquetcert_student_records', ['userid' => 'privacy:userid',
            'custom_grades' => 'privacy:records', 'tcc_title' => 'privacy:records', 'tcc_concept' => 'privacy:records',
            'cr_calculated' => 'privacy:records'], 'privacy:records');
        $collection->add_subsystem_link('core_files', [], 'privacy:files');
        $collection->add_database_table('piquetcert_holds', ['userid' => 'privacy:userid', 'reason' => 'privacy:records',
            'blockedby' => 'privacy:userid', 'releasedby' => 'privacy:userid', 'timecreated' => 'privacy:records',
            'timereleased' => 'privacy:records'], 'privacy:records');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
        $list = new \core_privacy\local\request\contextlist();
        $list->add_from_sql(
            'SELECT ctx.id FROM {context} ctx WHERE ctx.contextlevel=:level AND (
            EXISTS(SELECT 1 FROM {piquetcert_request} r WHERE r.userid=:u1 OR r.reviewedby=:u2 OR r.registeredby=:u3)
            OR EXISTS(SELECT 1 FROM {piquetcert_document} d WHERE d.userid=:u4 OR d.createdby=:u5 OR d.registeredby=:u6)
            OR EXISTS(SELECT 1 FROM {piquetcert_authority} a WHERE a.userid=:u7)
            OR EXISTS(SELECT 1 FROM {piquetcert_audit} l WHERE l.userid=:u8 OR l.targetid=:u9)
            OR EXISTS(SELECT 1 FROM {piquetcert_program} p WHERE p.createdby=:u10))',
            ['level' => CONTEXT_SYSTEM] + array_combine(array_map(fn($i)=>'u' . $i, range(1, 10)), array_fill(0, 10, $userid))
        );
        $list->add_from_sql(
            "SELECT ctx.id FROM {context} ctx JOIN {course_modules} cm ON cm.id = ctx.instanceid
            JOIN {modules} m ON m.id = cm.module
            WHERE ctx.contextlevel = :level AND m.name = :module AND
            (EXISTS (SELECT 1 FROM {piquetcert_issues} i WHERE i.piquetcertid = cm.instance AND i.userid = :user1)
            OR EXISTS (SELECT 1 FROM {piquetcert_student_records} r WHERE r.piquetcertid = cm.instance AND r.userid = :user2)
            OR EXISTS (SELECT 1 FROM {piquetcert_holds} h WHERE h.piquetcertid=cm.instance AND (h.userid=:user3 OR h.blockedby=:user4 OR h.releasedby=:user5)))",
            ['level' => CONTEXT_MODULE, 'module' => 'piquetcert', 'user1' => $userid, 'user2' => $userid,
            'user3' => $userid,
            'user4' => $userid,
            'user5' => $userid]
        );
        return $list;
    }

    private static function certificate(\context $context) {
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return false;
        }
        return get_coursemodule_from_id('piquetcert', $context->instanceid, 0, false, IGNORE_MISSING);
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contexts): void {
        global $DB;
        $userid = $contexts->get_user()->id;
        foreach ($contexts->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) {
                $writer = \core_privacy\local\request\writer::with_context($context);
                $requests = $DB->get_records('piquetcert_request', ['userid' => $userid], 'id', 'id,kind,status,reason,issueid,timecreated,timemodified');
                $documents = $DB->get_records('piquetcert_document', ['userid' => $userid], 'id', 'id,issueid,via,status,issuedat,certificatehash,transcripthash');
                $authority = $DB->get_records('piquetcert_authority', ['userid' => $userid], 'id', 'id,programid,authority,timecreated');
                $writer->export_data(['institutional'], (object)['requests' => array_values($requests), 'documents' => array_values($documents), 'appointments' => array_values($authority)]);
                foreach ($documents as $d) {
                    $writer->export_area_files(['institutional'], 'mod_piquetcert', 'official', $d->issueid);
                }
                continue;
            }
            if (!$cm = self::certificate($context)) {
                continue;
            }
            $issues = $DB->get_records('piquetcert_issues', ['piquetcertid' => $cm->instance, 'userid' => $userid]);
            $records = $DB->get_records('piquetcert_student_records', ['piquetcertid' => $cm->instance, 'userid' => $userid]);
            $writer = \core_privacy\local\request\writer::with_context($context);
            $holds = $DB->get_records('piquetcert_holds', ['piquetcertid' => $cm->instance, 'userid' => $userid]);
            // Subjects receive their own security status, not private investigation notes or other users' data.
            $holds = array_map(fn($h) => (object)['active' => $h->active, 'timecreated' => $h->timecreated,
                'timereleased' => $h->timereleased], array_values($holds));
            $writer->export_data([], (object)['issues' => array_values($issues), 'academicrecords' => array_values($records), 'securityholds' => $holds]);
            foreach ($issues as $issue) {
                $writer->export_area_files([], 'mod_piquetcert', 'issued', $issue->id);
            }
        }
    }

    private static function delete(\context $context, ?array $userids): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            // Statutory records require the institution's documented retention decision; never silently report erasure.
            foreach (
                ['piquetcert_request' => ['userid', 'reviewedby', 'registeredby'],
                    'piquetcert_document' => ['userid', 'createdby', 'registeredby'],
                    'piquetcert_authority' => ['userid'], 'piquetcert_audit' => ['userid', 'targetid'],
                    'piquetcert_program' => ['createdby']] as $table => $fields
            ) {
                foreach ($fields as $field) {
                    if (
                        $userids === null ? $DB->record_exists_select($table, '1=1') :
                            ($userids && $DB->get_records_list($table, $field, $userids, '', 'id', 0, 1))
                    ) {
                        throw new \moodle_exception('retainedofficialrecords', 'mod_piquetcert');
                    }
                }
            }
            return;
        }
        if (!$cm = self::certificate($context)) {
            return;
        }
        $select = 'piquetcertid = ?';
        $params = [$cm->instance];
        if ($userids !== null) {
            if (!$userids) {
                return;
            }
            [$insql, $inparams] = $DB->get_in_or_equal($userids);
            $select .= ' AND userid ' . $insql;
            $params = array_merge($params, $inparams);
        }
        $issuers = $DB->get_recordset_select('piquetcert_issues', $select, $params, 'id ASC', 'id');
        try {
            foreach ($issuers as $issue) {
                if ($DB->record_exists('piquetcert_document', ['issueid' => $issue->id])) {
                    throw new \moodle_exception('retainedofficialrecords', 'mod_piquetcert');
                }
            }
        } finally {
            $issuers->close();
        }
        $filers = $DB->get_recordset_select('piquetcert_issues', $select, $params, 'id ASC', 'id');
        try {
            foreach ($filers as $issue) {
                get_file_storage()->delete_area_files($context->id, 'mod_piquetcert', 'issued', $issue->id);
            }
        } finally {
            $filers->close();
        }
        $DB->delete_records_select('piquetcert_issues', $select, $params);
        $DB->delete_records_select('piquetcert_student_records', $select, $params);
        $DB->delete_records_select('piquetcert_holds', $select, $params);
        if ($userids !== null) {
            foreach ($userids as $userid) {
                $DB->set_field('piquetcert_holds', 'blockedby', 0, ['piquetcertid' => $cm->instance, 'blockedby' => $userid]);
                $DB->set_field('piquetcert_holds', 'releasedby', 0, ['piquetcertid' => $cm->instance, 'releasedby' => $userid]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        self::delete($context, null);
    }
    public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $contexts): void {
        foreach ($contexts->get_contexts() as $context) {
            self::delete($context, [$contexts->get_user()->id]);
        }
    }
    public static function get_users_in_context(\core_privacy\local\request\userlist $list): void {
        if ($list->get_context()->contextlevel === CONTEXT_SYSTEM) {
            foreach (['piquetcert_request', 'piquetcert_document', 'piquetcert_authority', 'piquetcert_audit'] as $table) {
                $list->add_from_sql('userid', "SELECT userid FROM {{$table}} WHERE userid>0", []);
            }
            foreach (
                ['piquetcert_request' => ['reviewedby', 'registeredby'], 'piquetcert_document' => ['createdby', 'registeredby'],
                    'piquetcert_audit' => ['targetid'], 'piquetcert_program' => ['createdby']] as $table => $fields
            ) {
                foreach ($fields as $field) {
                    $list->add_from_sql($field, "SELECT $field FROM {{$table}} WHERE $field>0", []);
                }
            }
            return;
        }
        if (!$cm = self::certificate($list->get_context())) {
            return;
        }
        foreach (['piquetcert_issues', 'piquetcert_student_records', 'piquetcert_holds'] as $table) {
            $list->add_from_sql('userid', "SELECT userid FROM {{$table}} WHERE piquetcertid = ?", [$cm->instance]);
        }
        foreach (['blockedby', 'releasedby'] as $field) {
            $list->add_from_sql($field, "SELECT $field FROM {piquetcert_holds} WHERE piquetcertid=? AND $field>0", [$cm->instance]);
        }
    }
    public static function delete_data_for_users(\core_privacy\local\request\approved_userlist $list): void {
        self::delete($list->get_context(), $list->get_userids());
    }
}
