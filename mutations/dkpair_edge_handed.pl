# Never hand the edge's dark colour to the stylesheet: the setting saves and nothing changes.
s/if \(\$dark !== null\) \{/if (false) {/;
