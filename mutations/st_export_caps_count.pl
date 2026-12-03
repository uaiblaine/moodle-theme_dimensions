# An export with too many entries is no longer refused.
s/if \(count\(\$pack\) \+ 1 > format::MAX_ZIP_ENTRIES\) \{/if (false) {/;
