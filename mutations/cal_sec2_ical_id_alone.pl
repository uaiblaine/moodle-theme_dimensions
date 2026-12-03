# Let a username beside an id pick the account.
s/if \(!empty\(\$userid\)\) \{\n(\s+\/\/ An id names)/if (!empty(\$userid) && empty(\$username)) {\n\$1/;
