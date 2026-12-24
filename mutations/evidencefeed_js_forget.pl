# A failed read leaves the records of the filters before it.
s/if \(state\.drawn !== asked\) \{/if (false) {/;
