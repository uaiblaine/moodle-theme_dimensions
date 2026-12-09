# Only the next step takes the program's overdue state.
s/if\ \(\$barover\ \|\|\ \(\$next\ \&\&\ \$overdue\)\)\ \{/if (\$barover || \$overdue) {/;
