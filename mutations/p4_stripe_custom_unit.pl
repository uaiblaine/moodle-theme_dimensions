# A custom unit outside the vocabulary is kept (read against the widest ceiling, so the mutation itself raises no notice).
s/if \(!is_string\(\$unit\) \|\| !in_array\(\$unit, self::UNITS, true\)\) \{/if (!is_string(\$unit)) {/;
s/self::MAX_COUNTS\[\$unit\]\);/self::MAX_COUNTS[\$unit] ?? 1095);/;
