# Somebody who may walk in is told when the program releases the course.
s/if \(\$state !== classifier::STATE_LOCKED \|\| \$mayenter \|\| \$heldonly\) \{/if (\$state !== classifier::STATE_LOCKED || \$heldonly) {/;
