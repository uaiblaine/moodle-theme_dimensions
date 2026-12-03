# Take the settings to write from the catalogue instead of core's page-access finder.
s/\$found = admin_find_write_settings\(\$root, \$data\);/\$found = []; foreach (\$write as \$k => \$r) { \$s = \$catalogue->entry(\$k)['setting']; \$found[\$s->get_full_name()] = \$s; }/;
