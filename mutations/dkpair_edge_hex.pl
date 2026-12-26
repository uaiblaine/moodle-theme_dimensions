# Let any stored colour of the edge into the SCSS, the dark one among them.
s/if \(!preg_match\([^\n]*\$stored\)\) \{/if (\$stored === '') {/;
