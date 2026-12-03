# A transaction a write left open inside is no longer dropped, so core refuses the next record.
s/if \(\$DB->is_transaction_started\(\)\) \{(?=\s*\/\/ A transaction Boost Union opened)/if (false) {/;
