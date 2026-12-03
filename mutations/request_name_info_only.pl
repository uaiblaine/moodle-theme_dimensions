# Read a name on enrol/index.php too, which reads the id alone: a listed id is then ghosted over an unlisted name.
s/if \(\$script === self::SCRIPT_INFO && \$name\) \{/if (\$name) {/;
