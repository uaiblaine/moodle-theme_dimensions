# Before the field exists the settings page offers the selection without the activity.
s/\(self::wrote_line\(\) \|\| landingfields::option_lines\(\$shortname\) === null\)/self::wrote_line()/;
