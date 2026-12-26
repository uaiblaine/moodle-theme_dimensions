# Drop the dark file: a site with light logos alone gets an address that names no file.
s/if \(\$file === ''\) \{/if (false) {/;
