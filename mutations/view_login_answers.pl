# Drop the view.php line of login_answers(): the visitor is then judged as on info.php (login page unless forcelogin).
s/if \(\$script === self::SCRIPT_VIEW \|\| \$script === self::SCRIPT_SECTION\) \{\n(\s*)return empty/if (\$script === self::SCRIPT_SECTION) {\n$1return empty/;
