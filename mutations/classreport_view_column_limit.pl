# The view lets a column past the limit be added.
s/if \(on && chosenkeys\.length \+ 1 > props\.maxcolumns\) \{/if (false) {/;
