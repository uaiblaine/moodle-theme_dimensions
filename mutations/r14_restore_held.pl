# Let only a record without a problem hold its row.
s/if \(\$names !== null\) \{/if (\$names !== null \&\& \$clean['invalid'] === '') {/;
