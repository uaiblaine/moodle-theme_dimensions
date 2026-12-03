# Replace a frozen course image with the picker: a user core refused the field gets a live upload.
s/if \(\$old->isFrozen\(\)\) \{/if (false) {/;
