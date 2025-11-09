<?php
namespace mod_zoomforeducationv1\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Evento: cuando se visualiza una instancia del módulo.
 */
class course_module_viewed extends \core\event\course_module_viewed {

    /**
     * Inicializa los datos del evento.
     */
    protected function init() {
        $this->data['crud'] = 'r'; // r = read
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'zoomforeducationv1';
    }

    /**
     * Devuelve el nombre localizable del evento.
     */
    public static function get_name() {
        return get_string('eventcoursemoduleviewed', 'mod_zoomforeducationv1');
    }

    /**
     * Devuelve la descripción del evento.
     */
    public function get_description() {
        return "El usuario con id '{$this->userid}' ha visto la instancia con id '{$this->objectid}' del módulo ZoomForEducationV1.";
    }

    /**
     * Devuelve la URL del evento.
     */
    public function get_url() {
        return new \moodle_url('/mod/zoomforeducationv1/view.php', ['id' => $this->contextinstanceid]);
    }
}
