# A zip is no longer refused for its summed uncompressed size.
s/if \(\$total > format::MAX_ZIP_TOTAL\) \{/if (false) {/;
