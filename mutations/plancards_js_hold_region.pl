# Remember a row of anything, a plan node outside the region included.
s/if \(!current \|\| !node \|\| !current\.contains\(node\)\) \{/if (!current || !node) {/;
