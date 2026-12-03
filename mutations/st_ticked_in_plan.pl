# A ticked key the file does not name is no longer set aside before its row is read.
s/if \(\$row === null\) \{/if (\$row === null \&\& false) {/;
