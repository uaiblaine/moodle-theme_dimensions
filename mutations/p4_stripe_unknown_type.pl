# Any string is a type: an unknown one is read as Stripe's word for it.
s/if \(!is_string\(\$type\) \|\| !in_array\(\$type, self::TYPES, true\)\) \{/if (!is_string(\$type)) {/;
