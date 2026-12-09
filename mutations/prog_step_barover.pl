# A step whose own bar ended is late.
s/if\ \(\$barover\ \|\|\ \(\$next\ \&\&\ \$overdue\)\)\ \{/if (\$next && \$overdue) {/;
