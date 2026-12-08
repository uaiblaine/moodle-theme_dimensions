# The dictionary builds the address itself: without it every course goes through course_get_url() and its two reads.
s/\$url = \$plain\[\$format\] \? new \\moodle_url\('\/course\/view\.php', \['id' => \(int\) \$row->id\]\) : \\course_get_url\(\$row\);/\$url = \\course_get_url(\$row);/;
