# Answer the calendar of a scope built for another viewer, their own events included.
s/if \(\$scope->viewerid !== \(int\) \$USER->id\) \{/if (false) {/;
