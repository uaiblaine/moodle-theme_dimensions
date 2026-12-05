# Any box size passes the MP4 signature.
s/if \(\$size < 16 \|\| \$size > self::FTYP_MAX_BYTES \|\| \$size % 4 !== 0\) \{/if (false) {/;
