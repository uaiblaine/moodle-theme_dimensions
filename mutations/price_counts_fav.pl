# The price facet's counts ignore the favourites.
s/if \(\$criteria->favourites && empty\(\$verdicts\[\$courseid\]\['favourite'\]\)\) \{/if (false) {/;
