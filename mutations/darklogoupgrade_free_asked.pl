# Never ask whether Boost Union's setting shows a file.
s/if \(\$file && !self::shows_a_file\(\$contextid, \$setting\)\) \{/if (\$file) {/;
