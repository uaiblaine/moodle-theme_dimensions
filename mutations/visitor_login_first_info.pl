# Leave /course/info.php's visitor to core, which reads the course (and errs on a missing one) before its login page.
s/if \(\$script !== self::SCRIPT_VIEW && \$script !== self::SCRIPT_INFO\) \{\n(\s*)return false;/if (\$script !== self::SCRIPT_VIEW) {\n$1return false;/;
