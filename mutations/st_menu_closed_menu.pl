# A menu whose rule lost a key is written visible.
s/if \(\$closed\) \{(?=\n[ \t]*\$data\['visible'\] = 0;)/if (false) {/;
