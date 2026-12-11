# The accounts are read while Stripe is off on the site.
s/if \(!\$ids \|\| !stripeterms::enabled\(\)\) \{/if (!\$ids) {/;
