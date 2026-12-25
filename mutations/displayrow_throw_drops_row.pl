# Keep what a listener answered before it threw.
s/(a display_row listener failed: ' \. \$e->getMessage\(\), DEBUG_DEVELOPER\);\s*)return null;/$1/;
