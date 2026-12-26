# Accept a term of any length from an account.
s/if \(strlen\(\$params\['query'\]\) > get_public_category_rows::MAX_QUERY_BYTES\) \{/if (false) {/;
