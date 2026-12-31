# The guest access keeps its link to the login page beside the card's own, where the selection says nothing of registering.
s/if \(\$card->loginlabel !== null\) \{/if (\$card->registration !== null) {/;
