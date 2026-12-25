# Ask for nobody instead of the session's user.
s/new display_row\(\(int\) \$USER->id\)/new display_row(0)/;
