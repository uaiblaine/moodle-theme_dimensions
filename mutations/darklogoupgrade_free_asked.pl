# Never ask whether Boost Union's setting is free.
s/if \(\$file && self::is_free\(\$contextid, \$setting\)\) \{/if (\$file) {/;
