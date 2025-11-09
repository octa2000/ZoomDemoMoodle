<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_zoomforeducationv1_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('zoomforeducationv1');

    // 2025110807: añadir meeting_id, zoomofficialid, role, timecreated, timemodified si no existen.
    if ($oldversion < 2025110807) {

        if (!$dbman->field_exists($table, new xmldb_field('meeting_id'))) {
            $field = new xmldb_field('meeting_id', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'introformat');
            $dbman->add_field($table, $field);
        }

        if (!$dbman->field_exists($table, new xmldb_field('zoomofficialid'))) {
            $field = new xmldb_field('zoomofficialid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'meeting_id');
            $dbman->add_field($table, $field);
        }

        if (!$dbman->field_exists($table, new xmldb_field('role'))) {
            $field = new xmldb_field('role', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'zoomofficialid');
            $dbman->add_field($table, $field);
        }

        if (!$dbman->field_exists($table, new xmldb_field('timecreated'))) {
            $field = new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'role');
            $dbman->add_field($table, $field);
        }

        if (!$dbman->field_exists($table, new xmldb_field('timemodified'))) {
            $field = new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'timecreated');
            $dbman->add_field($table, $field);
        }

        // Marca el punto de actualización.
        upgrade_mod_savepoint(true, 2025110807, 'zoomforeducationv1');
    }

    return true;
}
