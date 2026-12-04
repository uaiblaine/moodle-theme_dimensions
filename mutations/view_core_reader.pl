# Read the visitor as the guest on /course/view.php only under forcelogin, as on the other scripts.
s/if \(\$script === self::SCRIPT_VIEW \|\| \$script === self::SCRIPT_SECTION \|\| !empty\(\$CFG->forcelogin\)\) \{/if (\$script === self::SCRIPT_SECTION || !empty(\$CFG->forcelogin)) {/;
