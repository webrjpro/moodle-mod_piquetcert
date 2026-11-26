<?php
namespace mod_piquetcert\event;
defined('MOODLE_INTERNAL') || die();

/** Audit in the native Moodle log. Private violation reasons are kept out of public validation. */
final class security_changed extends \core\event\base {
    protected function init(): void {
        $this->data['crud'] = 'u'; $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'piquetcert';
    }
    public static function get_name(): string { return get_string('securitychanged', 'mod_piquetcert'); }
    public function get_description(): string {
        return 'Certificate security operation ' . $this->other['action'] . ' by user ' . $this->userid .
            ' on certificate ' . $this->objectid . '.';
    }
    public function get_url(): \moodle_url { return new \moodle_url('/mod/piquetcert/policy.php', ['id' => $this->contextinstanceid]); }
    public static function get_objectid_mapping(): array { return ['db' => 'piquetcert', 'restore' => 'piquetcert']; }
}
