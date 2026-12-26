# The upgrade writes the line and forgets it is the theme's.
s/contest::remember_line\(\);\n(\s*)return true;/return true;/;
