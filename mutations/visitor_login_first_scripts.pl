# Send the visitor to the login page on every script: /enrol/index.php and /course/index.php already do so before reading.
s/if \(\$script !== self::SCRIPT_VIEW && \$script !== self::SCRIPT_INFO && \$script !== self::SCRIPT_SECTION\) \{\n(\s*)return false;/if (false) {\n$1return false;/;
