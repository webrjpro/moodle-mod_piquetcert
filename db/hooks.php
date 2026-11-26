<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\mod_piquetcert\prontuario_documents::class, 'footer'],
    ],
];
