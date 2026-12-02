# Keep an index past the close of a window it counted, until the token turns.
s/if \(\$end > 0 && \$end < \$index\['validuntil'\]\) \{/if (false) {/;
