<?php
namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();

/** References the same immutable files from the student's academic record; never copies or republishes them. */
final class prontuario_documents {
    public static function footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER, $DB;
        if (!isloggedin() || isguestuser() || !in_array($PAGE->url->get_path(),
                ['/local/lumen10_prontuario/index.php', '/local/prontuario/index.php', '/mod/lumen10prontuario/view.php'], true)) {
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
            $links[] = \html_writer::link($url, s($p->name) . ' — via ' . (int)$d->via, ['class' => 'btn btn-outline-primary m-1']);
            if ($d->transcripthash) {
                $turl = new \moodle_url('/mod/piquetcert/academic.php', ['action' => 'download', 'issue' => $issue->id, 'transcript' => 1, 'sesskey' => sesskey()]);
                $links[] = \html_writer::link($turl, 'Histórico escolar', ['class' => 'btn btn-outline-primary m-1']);
            }
        }
        if ($links) {
            $hook->add_html('<section class="container my-4 border rounded p-3" data-academic-record-documents><h2>Documentos acadêmicos oficiais</h2><p>Arquivos liberados pela instituição, vinculados ao prontuário do aluno.</p>' . implode('', $links) . '</section>');
        }
    }
}
