# Compare a snapshot's record with every file area the table has today, the ones the snapshot never listed included.
s/if \(!array_key_exists\(\$area, \$files\)\) \{/if (false) {/;
