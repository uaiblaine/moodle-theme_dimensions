# Read enrol/index.php as the other scripts: it always sends a visitor to the login page, and would ghost them instead.
s/if \(\$script === self::SCRIPT_INFO \|\| \$script === self::SCRIPT_CATEGORY\) \{\n(\s*)return !empty/if (true) {\n${1}return !empty/;
