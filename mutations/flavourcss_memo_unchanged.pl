# Every run writes the memo, which drops the theme's cached configuration.
s/if \(!\$dryrun && \$failed !== \$known\) \{/if (!\$dryrun) {/;
