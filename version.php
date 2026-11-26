<?php
/**
 * mod_piquetcert — Certificado & Diploma Oficial com Histórico Escolar
 *
 * PROPRIEDADE INTELECTUAL EXCLUSIVA — TODOS OS DIREITOS RESERVADOS
 * Autor Único e Titular dos Direitos Autorais: Carlos Antonio de Oliveira Piquet
 * E-mail Oficial: carlos.piquet2016@gmail.com
 *
 * Protegido pela Lei de Software do Brasil (Lei nº 9.609/1998), Lei de Direitos
 * Autorais (Lei nº 9.610/1998) e Convenção Internacional de Berna.
 * É expressamente proibida a cópia, redistribuição, engenharia reversa ou uso comercial
 * não autorizado sem prévia permissão expressa por escrito do autor titular.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    Proprietary / All Rights Reserved
 */
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'mod_piquetcert';
$plugin->version = 2026112500;
$plugin->requires  = 2024100700; // Compatível a partir do Moodle 4.5 (LTS) até as versões mais recentes (5.0, 5.1, 5.2+).
$plugin->supported = [405, 502];
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '3.0.2';
