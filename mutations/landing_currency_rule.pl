# The landing price no longer fails closed on a currency that is not a three-letter code.
s/if \(price::currency\(\$instance\) === null\) \{/if (false) {/;
