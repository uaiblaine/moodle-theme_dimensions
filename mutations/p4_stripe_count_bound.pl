# Any positive count, past Stripe's ceiling.
s/if \(!is_int\(\$value\) \|\| \$value < 1 \|\| \$value > self::MAX_COUNT\) \{/if (!is_int(\$value) || \$value < 1) {/;
