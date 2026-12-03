# Store the fold from a post without the session key.
s/if \(\$key === '' \|\| !confirm_sesskey\(\$key\)\) \{/if (false) {/;
