<?php
namespace mod_piquetcert\form;
defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir . '/formslib.php');
final class hold extends \moodleform {
    public function definition(): void {
        $m = $this->_form;
        $m->addElement('header', 'security', get_string('securityholds', 'mod_piquetcert'));
        $m->addElement('static', 'target', get_string('securitytarget', 'mod_piquetcert'), s($this->_customdata['target']));
        $m->addElement('static', 'warning', '', get_string('securitywarning', 'mod_piquetcert'));
        $m->addElement('textarea', 'reason', get_string('securityjustification', 'mod_piquetcert'), ['rows' => 4, 'maxlength' => 2000]);
        $m->setType('reason', PARAM_TEXT); $m->addRule('reason', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string($this->_customdata['release'] ? 'securityrelease' : 'securityblock', 'mod_piquetcert'));
    }
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (\core_text::strlen(trim($data['reason'] ?? '')) < 10 || \core_text::strlen($data['reason'] ?? '') > 2000) {
            $errors['reason'] = get_string('securityreason', 'mod_piquetcert');
        }
        return $errors;
    }
}
