# The earlier draft: read the id first and the name only without one. ?id=1&name=<unlisted> is then judged on the
# site course while core shows the unlisted one.
s/if \(\$script === self::SCRIPT_INFO && \$name\) \{/if (\$script === self::SCRIPT_INFO && \$name && !\$id) {/;
