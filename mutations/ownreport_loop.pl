# Take the viewer's own report through every read; the later checks still leave it to core.
s/if \(\$namedid === \$userid\) \{/if (false) {/;
