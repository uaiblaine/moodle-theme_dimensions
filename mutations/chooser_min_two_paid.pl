# One paid way in alone becomes a chooser.
s/if \(count\(\$applications\) < 2 && count\(\$paid\) < 2\) \{/if (count(\$applications) < 2 && count(\$paid) < 1) {/;
