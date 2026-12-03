# A zip is no longer refused for holding more entries than the cap.
s/if \(\$zip->numFiles > format::MAX_ZIP_ENTRIES\) \{/if (false) {/;
