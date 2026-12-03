# A row the viewer may not see is no longer blanked.
s/if \(\$shown\) \{(?=\n\s*return \$row;)/if (true) {/;
