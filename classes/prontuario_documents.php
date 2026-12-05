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
 * Lumen10 Certificates classes prontuario documents.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** References the same immutable files from the student's academic record; never copies or republishes them. */
final class prontuario_documents {
    public static function footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER, $DB, $OUTPUT;
        if (
            !isloggedin() || isguestuser() || !in_array(
                $PAGE->url->get_path(),
                ['/local/lumen10_prontuario/index.php', '/local/prontuario/index.php', '/mod/lumen10prontuario/view.php'],
                true
            )
        ) {
            return;
        }
        $userid = optional_param('userid', (int)$USER->id, PARAM_INT);
        if ($userid < 1) {
            return;
        }
        $docs = $DB->get_records('piquetcert_document', ['userid' => $userid], 'issuedat DESC', '*', 0, 100);
        if (!$docs) {
            return;
        }
        $programids = array_values(array_unique(array_map(static fn($d) => (int)$d->programid, $docs)));
        $issueids = array_values(array_unique(array_map(static fn($d) => (int)$d->issueid, $docs)));
        $programs = $programids ? $DB->get_records_list('piquetcert_program', 'id', $programids) : [];
        $issues = $issueids ? $DB->get_records_list('piquetcert_issues', 'id', $issueids) : [];

        $links = [];
        foreach ($docs as $d) {
            $p = $programs[(int)$d->programid] ?? null;
            if (!$p || ((int)$USER->id !== $userid && !academic_registry::can($p, 'issue') && !academic_registry::can($p, 'audit'))) {
                continue;
            }
            $issue = $issues[(int)$d->issueid] ?? null;
            if (!$issue || $d->status !== 'issued' || security::held((int)$issue->piquetcertid, $userid)) {
                continue;
            }
            $url = new \moodle_url('/mod/piquetcert/academic.php', ['action' => 'download', 'issue' => $issue->id, 'sesskey' => sesskey()]);
            $links[] = ['url' => $url->out(false), 'label' => $p->name . ' — ' . get_string('copynumber', 'mod_piquetcert', $d->via)];
            if ($d->transcripthash) {
                $turl = new \moodle_url('/mod/piquetcert/academic.php', ['action' => 'download', 'issue' => $issue->id, 'transcript' => 1, 'sesskey' => sesskey()]);
                $links[] = ['url' => $turl->out(false), 'label' => get_string('transcript', 'mod_piquetcert')];
            }
        }
        if ($links) {
            $hook->add_html($OUTPUT->render_from_template('mod_piquetcert/record_documents', ['links' => $links]));
        }
    }
}
