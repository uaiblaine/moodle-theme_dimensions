# A custom unit outside the vocabulary is kept.
s/if \(!is_string\(\$unit\) \|\| !in_array\(\$unit, self::UNITS, true\) \|\| \$count === null\) \{/if (!is_string(\$unit) || \$count === null) {/;
