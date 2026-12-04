# Read section.php's auto-guest visitor as themselves without forcelogin, as on the scripts core does not log in.
s/if \(\$script === self::SCRIPT_VIEW \|\| \$script === self::SCRIPT_SECTION \|\| !empty\(\$CFG->forcelogin\)\) \{/if (\$script === self::SCRIPT_VIEW || !empty(\$CFG->forcelogin)) {/;
