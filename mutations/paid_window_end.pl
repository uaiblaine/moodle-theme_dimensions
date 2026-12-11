# A window that ended still states its price.
s/if \(\$end > 0 && \$end < \$now\) \{/if (false) {/;
