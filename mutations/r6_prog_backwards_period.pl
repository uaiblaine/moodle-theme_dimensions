# A completion before the start no longer moves the period start.
s/if \(\$last > 0 && \$last < \$first\)/if (false \&\& \$last < \$first)/;
