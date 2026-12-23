# After an empty answer a failed read shows the empty state and no retry.
s/if \(error && \(!loaded \|\| total === 0\)\) \{/if (error && !loaded) {/;
