# A ticked row that is not selectable (unknown, unchanged, invalid, not allowed) is written like a selectable one.
s/\} else if \(!plan::selectable\(\$row\)\) \{/} else if (false) {/;
