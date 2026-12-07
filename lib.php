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
 * Activity callbacks, student data and transcript services.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');

/**
 * Add a certificate activity instance.
 */
function piquetcert_add_instance($data, $mform) {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = time();
    // Rules can only be approved through the dedicated manager-authorised policy service.
    $data->certpolicy = null;
    $data->academicprogram = 0;

    if (isset($data->selected_courses)) {
        if (is_array($data->selected_courses)) {
            $data->selected_courses = implode(',', array_filter($data->selected_courses));
        }
    }

    $id = $DB->insert_record('piquetcert', $data);

    $context = context_module::instance($data->coursemodule);
    piquetcert_save_files($data, $context);

    return $id;
}

/**
 * Update a certificate activity instance.
 */
function piquetcert_update_instance($data, $mform) {
    global $DB;
    $data->id = $data->instance;
    unset($data->certpolicy);
    unset($data->academicprogram);
    $data->timemodified = time();

    if (isset($data->selected_courses)) {
        if (is_array($data->selected_courses)) {
            $data->selected_courses = implode(',', array_filter($data->selected_courses));
        }
    }

    $DB->update_record('piquetcert', $data);

    $context = context_module::instance($data->coursemodule);
    piquetcert_save_files($data, $context);

    return true;
}

/**
 * Save uploaded draft files in permanent Moodle file areas.
 */
function piquetcert_save_files($data, $context) {
    global $USER;
    $fileareas = [
        'logo_left',
        'logo_right',
        'watermark',
        'custom_frame',
        'signature_director',
        'signature_secretary',
    ];

    foreach ($fileareas as $area) {
        if (isset($data->$area)) {
            $draftfiles = get_file_storage()->get_area_files(
                context_user::instance($USER->id)->id,
                'user',
                'draft',
                (int)$data->$area,
                'id',
                false
            );
            foreach ($draftfiles as $file) {
                $info = $file->get_imageinfo();
                if (
                    !$file->is_valid_image() || !in_array($file->get_mimetype(), ['image/png', 'image/jpeg'], true) ||
                        !$info || $info['width'] * $info['height'] > 40000000 || $file->get_filesize() > 15728640
                ) {
                    throw new moodle_exception('invalidimage', 'mod_piquetcert');
                }
            }
            file_save_draft_area_files(
                $data->$area,
                $context->id,
                'mod_piquetcert',
                $area,
                0,
                ['subdirs' => 0, 'maxfiles' => 1]
            );
        }
    }
}

/**
 * Delete an activity only when official records can be preserved.
 */
function piquetcert_delete_instance($id) {
    global $DB;
    if (!$piquetcert = $DB->get_record('piquetcert', ['id' => $id])) {
        return false;
    }
    // Ordinary course/activity deletion must not destroy issued official records.
    // An approved Moodle privacy request is the separate, audited erasure workflow.
    if (
        $DB->record_exists('piquetcert_request', ['piquetcertid' => $id]) ||
            $DB->record_exists('piquetcert_issues', ['piquetcertid' => $id]) ||
            $DB->record_exists('piquetcert_student_records', ['piquetcertid' => $id]) ||
            $DB->record_exists('piquetcert_holds', ['piquetcertid' => $id])
    ) {
        throw new moodle_exception('retainedofficialrecords', 'mod_piquetcert');
    }

    $cm = get_coursemodule_from_instance('piquetcert', $id);
    if ($cm) {
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_piquetcert');
    }

    $DB->delete_records('piquetcert_student_records', ['piquetcertid' => $id]);
    $DB->delete_records('piquetcert_issues', ['piquetcertid' => $id]);
    $DB->delete_records('piquetcert', ['id' => $id]);

    return true;
}

/**
 * Report supported Moodle features.
 */
function piquetcert_supports($feature) {
    switch ($feature) {
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        default:
            return null;
    }
}

/**
 * Serve uploaded logos, signature images and frames.
 */
function piquetcert_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_login($course, false, $cm);

    $validareas = [
        'logo_left',
        'logo_right',
        'watermark',
        'custom_frame',
        'signature_director',
        'signature_secretary',
    ];

    if (!in_array($filearea, $validareas, true)) {
        return false;
    }

    require_capability('mod/piquetcert:manage', $context);
    $itemid = (int)array_shift($args);
    if ($itemid !== 0) {
        return false;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_piquetcert', $filearea, $itemid, $filepath, $filename);

    if (!$file) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Get or create the unique certificate issuance record.
 */
function piquetcert_get_or_create_issue($piquetcert, $userid) {
    return \mod_piquetcert\issuance::get_or_create($piquetcert, (int)$userid);
}

/**
 * Read student identity data from core and custom profile fields.
 */
function piquetcert_get_student_data($userid) {
    global $DB;

    $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

    $data = new stdClass();
    $data->id = $user->id;
    $data->fullname = fullname($user);
    $data->email = $user->email;
    $data->city = !empty($user->city) ? $user->city : get_string('notprovided', 'mod_piquetcert');
    $data->country = !empty($user->country) ? get_string($user->country, 'countries') : get_string('notprovided', 'mod_piquetcert');
    $data->department = !empty($user->department) ? $user->department : '';
    $data->institution = !empty($user->institution) ? $user->institution : '';

    $data->cpf = get_string('notprovided', 'mod_piquetcert');
    $data->rg = get_string('notprovided', 'mod_piquetcert');
    $data->orgao_rg = get_string('notprovided', 'mod_piquetcert');
    $data->data_nascimento = get_string('notprovided', 'mod_piquetcert');
    $data->nacionalidade = get_string('notprovided', 'mod_piquetcert');
    $data->naturalidade = get_string('notprovided', 'mod_piquetcert');
    $data->estado = get_string('notprovided', 'mod_piquetcert');

    $customfields = $DB->get_records_sql("
        SELECT f.shortname, d.data
        FROM {user_info_field} f
        JOIN {user_info_data} d ON d.fieldid = f.id
        WHERE d.userid = ?
    ", [$userid]);

    if ($customfields) {
        foreach ($customfields as $cf) {
            $key = \core_text::strtolower($cf->shortname);
            if (in_array($key, ['cpf', 'rg', 'orgao_rg', 'nacionalidade', 'naturalidade', 'estado', 'data_nascimento'], true)) {
                $data->$key = $cf->data;
            }
        }
    }

    return $data;
}

/**
 * Read transcript subjects, grades and workloads.
 * Category mode reads the selected category courses.
 * Course mode reads grade items from the current course.
 */
function piquetcert_get_student_transcript($piquetcert, $courseid, $userid, ?int $year = null) {
    global $DB;

    $items = [];
    $totalhours = 0;

    $raw_keywords = !empty($piquetcert->exclude_keywords) ? $piquetcert->exclude_keywords : get_string('excludedkeywordsdefault', 'mod_piquetcert');
    $keywords = array_filter(array_map('trim', explode(',', \core_text::strtolower($raw_keywords))));

    $selected_ids = [];
    if (!empty($piquetcert->selected_courses)) {
        $selected_ids = array_filter(array_map('intval', explode(',', $piquetcert->selected_courses)));
    }

    $courses_to_process = [];
    $categories = [];
    $maincourse = null;

    if ($piquetcert->source_mode === 'selected' || (!empty($selected_ids) && $piquetcert->source_mode === 'category')) {
        if (!empty($selected_ids)) {
            [$insql, $params] = $DB->get_in_or_equal($selected_ids);
            $rs = $DB->get_recordset_select(
                'course',
                "id $insql",
                $params,
                'sortorder ASC, fullname ASC',
                'id, fullname, shortname, category, sortorder, visible'
            );
            try {
                foreach ($rs as $c) {
                    $courses_to_process[(int)$c->id] = $c;
                }
            } finally {
                $rs->close();
            }
        }
    } else if ($piquetcert->source_mode === 'category' && !empty($piquetcert->categoryid)) {
        $rs = $DB->get_recordset(
            'course',
            ['category' => $piquetcert->categoryid],
            'sortorder ASC, fullname ASC',
            'id, fullname, shortname, category, sortorder, visible'
        );
        try {
            foreach ($rs as $c) {
                if ($c->id == SITEID) {
                    continue;
                }

                $cname_lower = \core_text::strtolower($c->fullname);
                $ignore = false;
                foreach ($keywords as $kw) {
                    if ($kw !== '' && \core_text::strpos($cname_lower, $kw) !== false) {
                        $ignore = true;
                        break;
                    }
                }
                if (!$ignore) {
                    $courses_to_process[$c->id] = $c;
                }
            }
        } finally {
            $rs->close();
        }
    }

    unset($courses_to_process[SITEID]);

    if (!empty($courses_to_process)) {
        $coursehours = \mod_piquetcert\course_hours::read($courses_to_process);

        // Preload categories, grade items and student grades in batches.
        $catids = array_values(array_unique(array_filter(array_map(static fn($c) => (int)$c->category, $courses_to_process))));
        $categories = $catids ? $DB->get_records_list('course_categories', 'id', $catids) : [];

        [$cinsql, $cinparams] = $DB->get_in_or_equal(array_keys($courses_to_process), SQL_PARAMS_NAMED);
        $cinparams['itemtype'] = 'course';
        $gradeitembycourse = [];
        $gids = [];
        $girs = $DB->get_recordset_select('grade_items', "courseid $cinsql AND itemtype = :itemtype", $cinparams, 'id ASC');
        try {
            foreach ($girs as $gi) {
                if (!isset($gradeitembycourse[(int)$gi->courseid])) {
                    $gradeitembycourse[(int)$gi->courseid] = $gi;
                    $gids[] = (int)$gi->id;
                }
            }
        } finally {
            $girs->close();
        }

        $gradesbyitem = [];
        if ($gids) {
            [$ginsql, $ginparams] = $DB->get_in_or_equal($gids, SQL_PARAMS_NAMED);
            $ginparams['userid'] = $userid;
            $ggrs = $DB->get_recordset_select('grade_grades', "itemid $ginsql AND userid = :userid", $ginparams);
            try {
                foreach ($ggrs as $gg) {
                    $gradesbyitem[(int)$gg->itemid] = $gg;
                }
            } finally {
                $ggrs->close();
            }
        }

        foreach ($courses_to_process as $c) {
            if ($c->id == SITEID) {
                continue;
            }

            $gradeitem = $gradeitembycourse[(int)$c->id] ?? null;
            $finalgrade = '-';
            $gradevalue = null;
            if ($gradeitem) {
                $grade = $gradesbyitem[(int)$gradeitem->id] ?? null;
                $gradevalue = \mod_piquetcert\academic::grade($grade, $gradeitem);
                $finalgrade = \mod_piquetcert\academic::format($gradevalue);
            }

            $ch = $coursehours[$c->id];
            $totalhours += $ch;

            $context = context_course::instance($c->id);
            $teachers = get_enrolled_users($context, 'moodle/course:update', 0, 'u.*', null, 0, 1);
            $teacher_name = get_string('notprovided', 'mod_piquetcert');
            if (!empty($teachers)) {
                $first_t = reset($teachers);
                $teacher_name = fullname($first_t);
            }

            $item = new stdClass();
            $item->id = $c->id;
            $item->name = $c->fullname;
            $item->ch = $ch;
            $item->turma = \mod_piquetcert\academic::category((int)$c->category, $year, $categories[(int)$c->category] ?? null)['turma'];
            $item->nota = $finalgrade;
            $item->gradevalue = $gradevalue;
            $item->professor = $teacher_name;
            $items[] = $item;
        }
    } else if ($piquetcert->source_mode === 'course') {
        $maincourse = get_course($courseid);
        $coursecat = $maincourse->category ? ($DB->get_record('course_categories', ['id' => $maincourse->category]) ?: null) : null;
        if ($coursecat) {
            $categories[(int)$coursecat->id] = $coursecat;
        }
        $courseturma = \mod_piquetcert\academic::category((int)$maincourse->category, $year, $coursecat)['turma'];
        $gradeitems = $DB->get_records_select('grade_items', 'courseid = ? AND itemtype != ? AND hidden = 0', [$courseid, 'course'], 'sortorder ASC');

        if (!empty($gradeitems)) {
            [$ginsql, $ginparams] = $DB->get_in_or_equal(array_keys($gradeitems), SQL_PARAMS_NAMED);
            $ginparams['userid'] = $userid;
            $gradesbyitem = [];
            $ggrs = $DB->get_recordset_select('grade_grades', "itemid $ginsql AND userid = :userid", $ginparams);
            try {
                foreach ($ggrs as $gg) {
                    $gradesbyitem[(int)$gg->itemid] = $gg;
                }
            } finally {
                $ggrs->close();
            }

            $tccids = [];
            foreach ($gradeitems as $gi) {
                if ($gi->itemmodule === 'lumen10tcc' && !empty($gi->iteminstance)) {
                    $tccids[] = (int)$gi->iteminstance;
                }
            }
            $tccactivities = ($tccids && class_exists('\\mod_lumen10tcc\\config') && $DB->get_manager()->table_exists('lumen10tcc'))
                ? $DB->get_records_list('lumen10tcc', 'id', array_values(array_unique($tccids)))
                : [];

            foreach ($gradeitems as $gi) {
                $itemname = $gi->itemname;
                if (empty($itemname)) {
                    continue;
                }

                $grade = $gradesbyitem[(int)$gi->id] ?? null;
                $gradevalue = \mod_piquetcert\academic::grade($grade, $gi);
                $finalgrade = \mod_piquetcert\academic::format($gradevalue);

                $ch = 0; // A course workload cannot be distributed across unrelated activities.
                if ($gi->itemmodule === 'lumen10tcc' && class_exists('\\mod_lumen10tcc\\config')) {
                    $activity = $tccactivities[(int)$gi->iteminstance] ?? null;
                    $config = $activity ? \mod_lumen10tcc\config::decode($activity->config) : [];
                    $ch = (float)($config['workloadhours'] ?? 0);
                }
                $totalhours += $ch;

                $item = new stdClass();
                $item->name = $itemname;
                $item->ch = $ch;
                $item->turma = $courseturma;
                $item->nota = $finalgrade;
                $item->gradevalue = $gradevalue;
                $item->professor = get_string('notprovided', 'mod_piquetcert');
                $items[] = $item;
            }
        }
    }

    if (empty($items)) {
        $course = $maincourse ?? $DB->get_record('course', ['id' => $courseid]);
        if ($course) {
            $maincourse = $course;
            $hours = \mod_piquetcert\course_hours::read([$course]);
            $ch = $hours[$course->id];
            if ($ch <= 0 && !empty($piquetcert->custom_total_hours)) {
                $ch = (float)$piquetcert->custom_total_hours;
            }
            $totalhours = $ch;

            $context = context_course::instance($course->id);
            $teachers = get_enrolled_users($context, 'moodle/course:update', 0, 'u.*', null, 0, 1);
            $teacher_name = get_string('notprovided', 'mod_piquetcert');
            if (!empty($teachers)) {
                $first_t = reset($teachers);
                $teacher_name = fullname($first_t);
            }

            $finalgrade = '-';
            $gradevalue = null;
            $gradeitem = $DB->get_record('grade_items', [
                'courseid' => $course->id,
                'itemtype' => 'course',
            ]);
            if ($gradeitem) {
                $grade = $DB->get_record('grade_grades', [
                    'itemid' => $gradeitem->id,
                    'userid' => $userid,
                ]);
                $gradevalue = \mod_piquetcert\academic::grade($grade, $gradeitem);
                $finalgrade = \mod_piquetcert\academic::format($gradevalue);
            }

            $precat = $categories[(int)$course->category] ?? null;
            $item = new stdClass();
            $item->id = $course->id;
            $item->name = $course->fullname;
            $item->ch = $ch;
            $item->turma = \mod_piquetcert\academic::category((int)$course->category, $year, $precat)['turma'];
            $item->nota = $finalgrade;
            $item->gradevalue = $gradevalue;
            $item->professor = $teacher_name;
            $items[] = $item;
        }
    }

    // A configured workload overrides the total only.
    if ($piquetcert->source_mode === 'course' && $totalhours <= 0) {
        $course = $maincourse ?? get_course($courseid);
        $maincourse = $course;
        $hours = \mod_piquetcert\course_hours::read([$course]);
        $totalhours = $hours[$courseid];
    }
    if (!empty($piquetcert->custom_total_hours)) {
        $totalhours = $piquetcert->custom_total_hours;
    }

    $courseids = $courses_to_process ? array_keys($courses_to_process) : [$courseid];
    $categoryid = $piquetcert->source_mode === 'category' && !empty($piquetcert->categoryid)
        ? (int)$piquetcert->categoryid : (int)($maincourse ?? get_course($courseid))->category;
    $preloadedcat = $categories[$categoryid] ?? null;

    return [
        'items' => $items,
        'total_ch' => $totalhours,
        'turma_label' => \mod_piquetcert\academic::category($categoryid, $year, $preloadedcat)['label'],
        'weighted_average' => \mod_piquetcert\academic::weighted($items),
        'tcc' => \mod_piquetcert\academic::tcc($courseids, $userid),
    ];
}

/**
 * Record an authorised activity view and update view-based completion.
 *
 * @param stdClass $certificate Certificate instance.
 * @param stdClass $course Course record.
 * @param stdClass $cm Course module record.
 * @param context_module $context Activity context.
 */
function piquetcert_view($certificate, $course, $cm, $context) {
    $event = \mod_piquetcert\event\course_module_viewed::create([
        'objectid' => $certificate->id, 'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('piquetcert', $certificate);
    $event->trigger();
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}
