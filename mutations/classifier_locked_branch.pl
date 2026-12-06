# A locked suspension reads as a plain suspension.
s/\} else if \(\$type === access::RELATIONSHIP_SUSPENDED && array_key_exists\(\$courseid, \$locked\)\) \{/} else if (false) {/;
