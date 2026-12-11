# An instance with no cost, its own or the default, is stated as a price.
s/if \(\$cost === null \|\| \$currency === null\) \{/if (\$currency === null) {/;
