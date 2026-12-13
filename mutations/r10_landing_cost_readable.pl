# Core is asked about a row whose cost or currency its payable cannot take (no cost of its own, the default's price).
s/if \(!is_numeric\(\$instance->cost \?\? null\) \|\| !is_string\(\$instance->currency \?\? null\)\) \{/if (false) {/;
