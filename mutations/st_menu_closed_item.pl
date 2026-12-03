# An item whose rule lost a key is written visible.
s/if \(\$closed\) \{(?=\n[ \t]*\$itemdata\['visible'\] = 0;)/if (false) {/;
