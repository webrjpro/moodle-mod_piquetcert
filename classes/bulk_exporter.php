<?php
// ==============================================================================
// mod_piquetcert — Emissor e Empacotador em Lote (.ZIP)
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
namespace mod_piquetcert;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filestorage/zip_packer.php');
require_once($CFG->libdir . '/filelib.php');

class bulk_exporter {

    /**
     * Gera os certificados de todos os alunos selecionados e dispara o download do ZIP
     *
     * @param stdClass $piquetcert Instância do certificado
     * @param stdClass $course Curso Moodle
     * @param array $userids Array de IDs dos alunos selecionados
     */
    public static function download_zip($piquetcert, $course, array $userids) {
        global $CFG, $DB;

        require_capability('mod/piquetcert:manage', issuance::context($piquetcert));
        $userids = array_values(array_unique(array_map('intval', $userids)));
        if (!$userids || count($userids) > 100) {
            throw new \moodle_exception('bulklimit', 'mod_piquetcert');
        }
        // Validate the entire selection before creating any new official record.
        foreach ($userids as $uid) {
            issuance::require_download($piquetcert, $uid);
            $issue = issuance::existing($piquetcert, $uid);
            if (($issue && !empty($issue->revokedat)) || (!$issue && issuance::pending($piquetcert, $uid))) {
                throw new \moodle_exception('issuancepending', 'mod_piquetcert');
            }
        }
        // Criar pasta temporária única
        $tempdir = make_request_directory();
        $files_to_zip = [];
        $users = $DB->get_records_list('user', 'id', $userids);

        try {
            foreach ($userids as $uid) {
                $user = $users[$uid] ?? null;
                if (!$user) {
                    continue;
                }

                // Gerar o PDF deste aluno
                $pdf_content = pdf_generator::generate($piquetcert, $course, $uid, 'S');

                // Nome limpo e profissional para o arquivo
                $clean_name = clean_filename(fullname($user));
                $pdf_filename = 'Certificado_' . $clean_name . '_' . $uid . '.pdf';
                $pdf_path = $tempdir . '/' . $pdf_filename;

                // Gravar arquivo temporário
                file_put_contents($pdf_path, $pdf_content);
                $files_to_zip[$pdf_filename] = $pdf_path;
            }

            if (empty($files_to_zip)) {
                throw new \moodle_exception('no_students_selected', 'mod_piquetcert');
            }

            // Nome do arquivo ZIP
            $zip_filename = 'Certificados_' . clean_filename($course->shortname) . '_' . date('Ymd_His') . '.zip';
            $zip_path = $tempdir . '/' . $zip_filename;

            // Empacotar com o zip_packer nativo do Moodle
            $packer = get_file_packer('application/zip');
            $packed = $packer->archive_to_pathname($files_to_zip, $zip_path);

            if (!$packed) {
                throw new \moodle_exception('cannotcreatezip', 'error');
            }
        } finally {
            // Limpar os PDFs temporários individuais da pasta
            foreach ($files_to_zip as $fpath) {
                @unlink($fpath);
            }
        }

        // Revalidar bloqueios cautelares antes de entregar o pacote ZIP no navegador
        try {
            foreach ($userids as $uid) {
                security::require_clear((int)$piquetcert->id, (int)$uid);
            }
        } catch (\Throwable $e) {
            @unlink($zip_path);
            throw $e;
        }
        send_temp_file($zip_path, $zip_filename);
        exit();
    }
}
