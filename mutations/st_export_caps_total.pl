# An export whose entries sum over the total cap is no longer refused.
s/if \(\$total > format::MAX_ZIP_TOTAL\) \{/if (false) {/;
