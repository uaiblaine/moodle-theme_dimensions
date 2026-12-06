# Every course the plugin lists is read as locked, the open ones included.
s/if \(empty\(\$entry\[.locked.\]\)\) \{/if (false) {/;
