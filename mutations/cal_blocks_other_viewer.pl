# Count core's month context under a scope built for another viewer.
s/if \(\$scope->viewerid !== \(int\) \$USER->id\) \{/if (false) {/;
