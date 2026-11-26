<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_piquetcert_install(): void {
    \mod_piquetcert\course_hours::ensure_field();
}
