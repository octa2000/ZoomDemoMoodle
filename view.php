<?php
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);

$cm     = get_coursemodule_from_id('zoomforeducationv1', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);

// Capacidad (si la declaraste en db/access.php).
if (!has_capability('mod/zoomforeducationv1:view', $context)) {
    throw new required_capability_exception($context, 'mod/zoomforeducationv1:view', 'nopermissions', '');
}

$PAGE->set_context($context);
$PAGE->set_cm($cm, $course);
$PAGE->set_url('/mod/zoomforeducationv1/view.php', ['id' => $id]);
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_title(get_string('pluginname', 'mod_zoomforeducationv1'));


// Evento de vista.
$event = \mod_zoomforeducationv1\event\course_module_viewed::create([
    'objectid' => $cm->instance,
    'context'  => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('course_modules', $cm);
$event->trigger();

// Config del plugin (Ajustes admin del plugin).
$sdkkey = (string)get_config('mod_zoomforeducationv1', 'sdkkey');
$role   = optional_param('role', 0, PARAM_INT);

// Reunión oficial (plugin mod_zoom); toma la más reciente.
$zoomrecord = $DB->get_records('zoom', ['course' => $course->id],
    'timemodified DESC, id DESC', 'id, meeting_id, password', 0, 1);
$zoomrecord = $zoomrecord ? reset($zoomrecord) : null;


// Marca de finalización: **antes del header** (evita el warning).
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'mod_zoomforeducationv1'));

if (!$zoomrecord || empty($zoomrecord->meeting_id)) {
    echo $OUTPUT->notification(get_string('nozoomincourse', 'mod_zoomforeducationv1'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

// Normaliza meeting number.
$meetingnumber = preg_replace('/\D+/', '', (string)$zoomrecord->meeting_id);
$meetingpass   = (string)($zoomrecord->password ?? '');

$signatureurl = (new moodle_url('/mod/zoomforeducationv1/signature.php', [
    'meetingNumber' => $meetingnumber,
    'role'          => $role,
]))->out(false);

// Expone config segura al JS (nada de secret).
$jsconfig = [
    'meetingNumber'     => $meetingnumber,
    'password'          => $meetingpass,
    'role'              => (int)$role,
    'sdkKey'            => $sdkkey,
    'signatureEndpoint' => $signatureurl,
    'wwwroot'           => $CFG->wwwroot,
    'fullname'          => fullname($USER),
    'courseid'          => (int)$course->id,
    'cmid'              => (int)$cm->id,
];

echo html_writer::div('', '', ['id' => 'root']);

echo html_writer::script('window.__ZOOM_MEETING = ' . json_encode(
    $jsconfig,
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) . ';');

// **OJO**: No incluyas NINGÚN <script> de 3.8.0.
// Solo tu boot y tu bundle:
echo html_writer::tag('script', '', [
    'type' => 'module',
    'src'  => $CFG->wwwroot . '/mod/zoomforeducationv1/app/assets/boot-zoom.js',
]);

echo html_writer::tag('script', '', [
    'type' => 'module',
    'src'  => $CFG->wwwroot . '/mod/zoomforeducationv1/app/assets/index-sFHjtI2_.js',
]);

echo $OUTPUT->footer();
