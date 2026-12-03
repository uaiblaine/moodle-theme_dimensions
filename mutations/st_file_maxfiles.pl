# A file setting takes more files than its picker allows.
s/if \(\$maxfiles > 0 && count\(\$entries\) > \$maxfiles\) \{/if (false) {/;
