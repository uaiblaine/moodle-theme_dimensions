# A byte rule of the image report fires at its limit, not one byte above it.
s/if \(\$limit !== null && \$bytes > \$limit\) \{/if (\$limit !== null \&\& \$bytes >= \$limit) {/;
