# A custom count past its unit's ceiling is read as terms.
s/if \(!is_int\(\$value\) \|\| \$value < 1 \|\| \$value > \$max\) \{/if (!is_int(\$value) || \$value < 1) {/;
