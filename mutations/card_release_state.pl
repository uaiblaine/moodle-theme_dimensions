# Every state prints the release line.
s/if \(\$state !== classifier::STATE_LOCKED \|\| \$mayenter \|\| \$heldonly\) \{/if (\$mayenter || \$heldonly) {/;
