# The price facet's counts ignore the state chip.
s/if \(\$criteria->state !== null && classifier::chip\(\$verdicts\[\$courseid\]\['state'\]\) !== \$criteria->state\) \{/if (false) {/;
