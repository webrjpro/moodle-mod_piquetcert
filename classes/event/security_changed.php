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
 * Lumen10 Certificates classes event security changed.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\event;
defined('MOODLE_INTERNAL') || die();

/** Audit in the native Moodle log. Private violation reasons are kept out of public validation. */
final class security_changed extends \core\event\base {
    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'piquetcert';
    }
    public static function get_name(): string {
        return get_string('securitychanged', 'mod_piquetcert');
    }
    public function get_description(): string {
        return 'Certificate security operation ' . $this->other['action'] . ' by user ' . $this->userid .
            ' on certificate ' . $this->objectid . '.';
    }
    public function get_url(): \moodle_url {
        return new \moodle_url('/mod/piquetcert/policy.php', ['id' => $this->contextinstanceid]);
    }
    public static function get_objectid_mapping(): array {
        return ['db' => 'piquetcert', 'restore' => 'piquetcert'];
    }
}
