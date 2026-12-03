# An export entry over its cap is no longer refused.
s/if \(\$file->get_filesize\(\) > format::MAX_ZIP_ENTRY\) \{/if (false) {/;
