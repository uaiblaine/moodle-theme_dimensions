# The card's link forgets the route: a locked course with a route in still links to the program.
s/if \(\$state === classifier::STATE_LOCKED && !\$hasroute\) \{/if (\$state === classifier::STATE_LOCKED) {/;
