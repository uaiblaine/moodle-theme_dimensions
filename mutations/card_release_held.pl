# An event already held prints the release line.
s/if \(\$state !== classifier::STATE_LOCKED \|\| \$mayenter \|\| \$heldonly\) \{/if (\$state !== classifier::STATE_LOCKED || \$mayenter) {/;
