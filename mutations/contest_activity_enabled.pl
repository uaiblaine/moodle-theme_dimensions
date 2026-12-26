# A disabled activity counts as there.
s/return isset\(\\core_plugin_manager::instance\(\)->get_enabled_plugins\('mod'\)\[self::MODNAME\]\);/return true;/;
