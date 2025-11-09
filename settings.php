<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $page = new admin_settingpage('modsettingzoomforeducationv1',
        get_string('pluginadministration', 'mod_zoomforeducationv1'));

    $page->add(new admin_setting_configtext(
        'mod_zoomforeducationv1/sdkkey',
        get_string('apikey', 'mod_zoomforeducationv1'),
        get_string('apikey_help', 'mod_zoomforeducationv1'),
        '', PARAM_RAW_TRIMMED
    ));

    $page->add(new admin_setting_configtext(
        'mod_zoomforeducationv1/sdksecret',
        get_string('apisecret', 'mod_zoomforeducationv1'),
        get_string('apisecret_help', 'mod_zoomforeducationv1'),
        '', PARAM_RAW_TRIMMED
    ));

    $ADMIN->add('modsettings', $page);
}

