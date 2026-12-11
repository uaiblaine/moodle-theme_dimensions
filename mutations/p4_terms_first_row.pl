# A later row for the same gateway overwrites the first, instead of the first (lowest id) deciding as core reads it.
s/if \(isset\(\$seen\[\$id\]\[\$gateway\]\)\) \{/if (false) {/;
