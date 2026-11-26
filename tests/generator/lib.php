<?php
defined('MOODLE_INTERNAL') || die();

/** Isolated Moodle test fixtures; production records are never used. */
class mod_piquetcert_generator extends testing_module_generator {
    public function create_instance($record = null, ?array $options = null) {
        $record = (object)(array)$record;
        foreach (['name' => 'Certificado de exemplo', 'source_mode' => 'course',
                'min_grade' => 0, 'min_attendance' => 0] as $key => $value) {
            if (!isset($record->$key)) { $record->$key = $value; }
        }
        return parent::create_instance($record, (array)$options);
    }
}
