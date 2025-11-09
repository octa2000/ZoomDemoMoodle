<?php
// This file is part of Moodle - https://moodle.org/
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
 * Listado de todas las instancias del módulo en un curso.
 *
 * @package     mod_zoomforeducationv1
 * @copyright   2025
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // ID del curso.

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course);

$coursecontext = context_course::instance($course->id);

// Evento estándar de listado de instancias.
$event = \core\event\course_module_instance_list_viewed::create([
    'context' => $coursecontext,
]);
$event->add_record_snapshot('course', $course);
$event->trigger();

// Configuración de la página.
$PAGE->set_url('/mod/zoomforeducationv1/index.php', ['id' => $id]);
$PAGE->set_title(format_string($course->fullname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($coursecontext);

echo $OUTPUT->header();

$modulenameplural = get_string('modulenameplural', 'mod_zoomforeducationv1');
echo $OUTPUT->heading($modulenameplural);

// Obtiene todas las instancias del módulo dentro del curso.
$instances = get_all_instances_in_course('zoomforeducationv1', $course);

if (empty($instances)) {
    echo $OUTPUT->notification(get_string('nozoomincourse', 'mod_zoomforeducationv1'), 'notifyproblem');
    echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $course->id]));
    echo $OUTPUT->footer();
    exit;
}

// Configura tabla de visualización.
$table = new html_table();
$table->attributes['class'] = 'generaltable mod_index';

switch ($course->format) {
    case 'weeks':
        $table->head  = [get_string('week'), get_string('name')];
        $table->align = ['center', 'left'];
        break;

    case 'topics':
        $table->head  = [get_string('topic'), get_string('name')];
        $table->align = ['center', 'left'];
        break;

    default:
        $table->head  = [get_string('name')];
        $table->align = ['left'];
        break;
}

// Arma las filas con enlaces a cada instancia.
foreach ($instances as $instance) {
    $link = html_writer::link(
        new moodle_url('/mod/zoomforeducationv1/view.php', ['id' => $instance->coursemodule]),
        format_string($instance->name, true),
        ['class' => $instance->visible ? '' : 'dimmed']
    );

    if ($course->format === 'weeks' || $course->format === 'topics') {
        $table->data[] = [$instance->section, $link];
    } else {
        $table->data[] = [$link];
    }
}

echo html_writer::table($table);
echo $OUTPUT->footer();
