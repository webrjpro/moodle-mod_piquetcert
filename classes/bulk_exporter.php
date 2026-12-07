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
 * Lumen10 Certificates classes bulk exporter.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filestorage/zip_packer.php');
require_once($CFG->libdir . '/filelib.php');

class bulk_exporter {
    /**
     * Generate authorised certificates and download the ZIP archive.
     *
     * @param stdClass $piquetcert Certificate instance.
     * @param stdClass $course Moodle course.
     * @param array $userids Selected student identifiers.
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

        $tempdir = make_request_directory();
        $files_to_zip = [];
        $users = $DB->get_records_list('user', 'id', $userids);

        try {
            foreach ($userids as $uid) {
                $user = $users[$uid] ?? null;
                if (!$user) {
                    continue;
                }

                // Generate the PDF for this student.
                $pdf_content = pdf_generator::generate($piquetcert, $course, $uid, 'S');

                $clean_name = clean_filename(fullname($user));
                $pdf_filename = get_string('certificatefilenameprefix', 'mod_piquetcert') . $clean_name . '_' . $uid . '.pdf';
                $pdf_path = $tempdir . '/' . $pdf_filename;

                file_put_contents($pdf_path, $pdf_content);
                $files_to_zip[$pdf_filename] = $pdf_path;
            }

            if (empty($files_to_zip)) {
                throw new \moodle_exception('no_students_selected', 'mod_piquetcert');
            }

            $zip_filename = get_string('certificateszipprefix', 'mod_piquetcert') . clean_filename($course->shortname) . '_' . date('Ymd_His') . '.zip';
            $zip_path = $tempdir . '/' . $zip_filename;

            // Package files using Moodle's native zip_packer.
            $packer = get_file_packer('application/zip');
            $packed = $packer->archive_to_pathname($files_to_zip, $zip_path);

            if (!$packed) {
                throw new \moodle_exception('cannotcreatezip', 'error');
            }
        } finally {
            foreach ($files_to_zip as $fpath) {
                @unlink($fpath);
            }
        }

        // Revalidate precautionary security holds before streaming the ZIP archive.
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
