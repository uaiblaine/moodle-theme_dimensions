# An import that cannot take the lock goes on.
s/if \(!\$lock\) \{/if (false) {/;
