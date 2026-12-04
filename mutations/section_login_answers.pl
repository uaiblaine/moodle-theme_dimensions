# Judge section.php's visitor as an unknown script (always the login page): a visitor core logs in as the guest is then sent to log in.
s/if \(\$script === self::SCRIPT_VIEW \|\| \$script === self::SCRIPT_SECTION\) \{\n(\s*)return empty/if (\$script === self::SCRIPT_VIEW) {\n$1return empty/;
