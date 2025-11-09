<?php
// This file is part of Moodle - https://moodle.org/
//
// (licencia GPL)

defined('MOODLE_INTERNAL') || die();

/**
 * Qué features soporta el módulo.
 */
function zoomforeducationv1_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        default:
            return null;
    }
}

/**
 * Normaliza un meeting number (solo dígitos).
 */
function zoomforeducationv1_sanitize_meeting($value): string {
    $digits = preg_replace('/\D+/', '', (string)$value);
    return (string)$digits;
}

/**
 * Rellena $data->meeting_id a partir de zoomofficialid o del campo manual.
 */
function zoomforeducationv1_resolve_meeting(stdClass $data): stdClass {
    global $DB;

    // Si eligieron una reunión del plugin oficial (mod_zoom), la copiamos.
    if (!empty($data->zoomofficialid)) {
        $zoom = $DB->get_record('zoom', ['id' => (int)$data->zoomofficialid], 'id,meeting_id', IGNORE_MISSING);
        if ($zoom && !empty($zoom->meeting_id)) {
            $data->meeting_id = zoomforeducationv1_sanitize_meeting($zoom->meeting_id);
        }
    }

    // Si no hay oficial o está vacío, usamos el manual (si viene).
    if (empty($data->meeting_id) && !empty($data->meeting_id)) {
        $data->meeting_id = zoomforeducationv1_sanitize_meeting($data->meeting_id);
    } else {
        // Si ya venía seteado, igual lo saneamos.
        $data->meeting_id = zoomforeducationv1_sanitize_meeting($data->meeting_id ?? '');
    }

    return $data;
}

/**
 * Crear instancia.
 */
function zoomforeducationv1_add_instance($data, $mform) {
    global $DB;

    // Campos estándar (intro).
    if (!isset($data->introformat)) {
        $data->introformat = FORMAT_HTML;
    }

    // role puede no venir del form en algunos flujos.
    if (!isset($data->role)) {
        $data->role = 0;
    }

    // Resolver meeting_id según zoomofficialid / manual.
    $data = zoomforeducationv1_resolve_meeting($data);

    $data->timecreated  = time();
    $data->timemodified = $data->timecreated;

    return $DB->insert_record('zoomforeducationv1', $data);
}

/**
 * Actualizar instancia.
 */
function zoomforeducationv1_update_instance($data, $mform) {
    global $DB;

    // En updates, Moodle pasa la PK en $data->instance.
    $data->id = (int)$data->instance;

    if (!isset($data->introformat)) {
        $data->introformat = FORMAT_HTML;
    }
    if (!isset($data->role)) {
        $data->role = 0;
    }

    // Re-resolver meeting_id si cambiaron la selección.
    $data = zoomforeducationv1_resolve_meeting($data);

    $data->timemodified = time();

    return $DB->update_record('zoomforeducationv1', $data);
}

/**
 * Borrar instancia.
 */
function zoomforeducationv1_delete_instance($id) {
    global $DB;

    if (!$instance = $DB->get_record('zoomforeducationv1', ['id' => $id])) {
        return false;
    }

    // Si tuvieras tablas hijas, eliminarlas aquí.

    return $DB->delete_records('zoomforeducationv1', ['id' => $id]);
}

/**
 * Información para la vista de curso (opcional, ayuda a mostrar detalles).
 */
function zoomforeducationv1_get_coursemodule_info($cm) {
    global $DB;

    if (!$instance = $DB->get_record('zoomforeducationv1', ['id' => $cm->instance],
        'id,name,meeting_id,zoomofficialid')) {
        return null;
    }

    $info = new cached_cm_info();
    $info->name = $instance->name;

    if (!empty($instance->meeting_id)) {
        $info->content = get_string('meetingid', 'zoomforeducationv1') . ': ' . s($instance->meeting_id);
    }

    return $info;
}
