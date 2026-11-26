<?php
namespace mod_piquetcert\event;
defined('MOODLE_INTERNAL') || die();
final class certificate_revoked extends \core\event\base {
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'piquetcert_issues';
    }
    public static function get_name() { return get_string('certificaterevoked', 'mod_piquetcert'); }
    public function get_description() { return "User {$this->userid} revoked certificate issue {$this->objectid}."; }
}
