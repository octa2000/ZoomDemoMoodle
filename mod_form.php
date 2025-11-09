<?php
// This file is part of Moodle - https://moodle.org/
//
// (licencia GPL)

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Formulario de creación/edición del módulo Zoom For Education v1.
 *
 * @package   mod_zoomforeducationv1
 */
class mod_zoomforeducationv1_mod_form extends moodleform_mod {

    public function definition() {
        global $DB, $COURSE;

        $mform = $this->_form;

        // ===== General =====
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Nombre de la actividad.
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        // Ayuda del nombre.
        $mform->addHelpButton('name', 'modulename_help', 'zoomforeducationv1');

        // Intro estándar (descripción).
        $this->standard_intro_elements();

        // ===== Config propia del módulo =====
        $mform->addElement(
            'header',
            'zoomforeducationv1fieldset',
            get_string('zoomforeducationv1fieldset', 'zoomforeducationv1')
        );

        // 1) Selector de reunión oficial (mod_zoom) del curso.
        $zoomoptions = [];
        if (!empty($COURSE->id)) {
            $records = $DB->get_records('zoom', ['course' => $COURSE->id], 'name ASC', 'id, name, meeting_id');
            foreach ($records as $r) {
                $label = trim($r->name) !== '' ? $r->name : ('Zoom #'.$r->id);
                $label .= !empty($r->meeting_id) ? ' ('.$r->meeting_id.')' : '';
                $zoomoptions[$r->id] = $label;
            }
        }

        if (!empty($zoomoptions)) {
            $mform->addElement(
                'select',
                'zoomofficialid',
                get_string('zoomofficialid', 'zoomforeducationv1'),
                [0 => get_string('none')] + $zoomoptions
            );
            $mform->setDefault('zoomofficialid', 0);
            $mform->setType('zoomofficialid', PARAM_INT);
            $mform->addHelpButton('zoomofficialid', 'zoomofficialid_help', 'zoomforeducationv1');
        } else {
            $mform->addElement('static', 'nozoominfo', '',
                get_string('nozoomavailable', 'zoomforeducationv1'));
        }

        // 2) Meeting Number manual (si no querés usar el oficial).
        $mform->addElement(
            'text',
            'meeting_id',
            get_string('meetingid', 'zoomforeducationv1'),
            ['size' => '20', 'placeholder' => 'e.g. 82112345678']
        );
        $mform->setType('meeting_id', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('meeting_id', 'meetingid_help', 'zoomforeducationv1');

        // Deshabilitar el campo manual si se eligió oficial.
        $mform->disabledIf('meeting_id', 'zoomofficialid', 'neq', 0);

        // 3) Rol por defecto (0=attendee, 1=host).
        $mform->addElement('select', 'role', get_string('role', 'zoomforeducationv1'), [
            0 => get_string('attendee', 'zoomforeducationv1'),
            1 => get_string('host', 'zoomforeducationv1'),
        ]);
        $mform->setDefault('role', 0);
        $mform->setType('role', PARAM_INT);

        // ===== Elementos estándar del CM (disponibilidad, grupos, etc.) =====
        $this->standard_coursemodule_elements();

        // Botones.
        $this->add_action_buttons();
    }

    /**
     * Validación del formulario.
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);

        $hasofficial = !empty($data['zoomofficialid']);
        $hasmanual   = !empty($data['meeting_id']);

        // Si NO eligió zoom oficial y TAMPOCO escribió meeting_id → error.
        if (!$hasofficial && !$hasmanual) {
            $errors['meeting_id'] = get_string('err_meetingrequired', 'zoomforeducationv1');
        }

        // Si escribió meeting_id, validá formato (sólo dígitos).
        if ($hasmanual) {
            $digits = preg_replace('/\D+/', '', (string)$data['meeting_id']);
            if ($digits === '') {
                $errors['meeting_id'] = get_string('err_meeting_format', 'zoomforeducationv1');
            }
        }

        // Si eligió zoom oficial, asegurate que exista.
        if ($hasofficial && !empty($data['zoomofficialid'])) {
            if (!$DB->record_exists('zoom', ['id' => (int)$data['zoomofficialid']])) {
                $errors['zoomofficialid'] = get_string('err_zoomnotfound', 'zoomforeducationv1');
            }
        }

        return $errors;
    }
}
