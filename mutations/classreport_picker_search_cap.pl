# Search the picker for a text of any length.
s/if \(strlen\(\$params\['search'\]\) > get_public_category_rows::MAX_QUERY_BYTES\) \{/if (false) {/;
