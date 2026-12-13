# Correct the address only for a dropped price facet (R11-M2): the dropped order stays named in the address.
s/if \(!repriced && !reordered\) \{/if (!repriced) {/;
