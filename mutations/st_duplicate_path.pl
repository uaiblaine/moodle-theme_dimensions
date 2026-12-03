# A manifest naming a path twice is no longer refused (each of the three readers).
s/if \(isset\(\$paths\[\$path\]\)\) \{/if (false) {/;
