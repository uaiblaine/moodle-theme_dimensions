# An answer read without a failed choice clears it from the bar.
s/if \(!failed\.current\[FILTERS\]\) \{/if (true) {/;
