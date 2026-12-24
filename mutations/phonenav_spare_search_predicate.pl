# Offer the search to a person who may not use it: core draws them no search, and the entry opens an error.
s/if \(!empty\(\$CFG->enableglobalsearch\) && has_capability\('moodle\/search:query', \\core\\context\\system::instance\(\)\)\) \{/if (!empty(\$CFG->enableglobalsearch)) {/;
