# Let an end date already past, which a guest instance outlives, expire the index it is built into.
s/if \(\$end >= \$now && \$end < \$index/if (\$end > 0 \&\& \$end < \$index/;
