# Judge rows over a scope built for another viewer, with that viewer's clamps and enrolments.
s/if \(\$scope->viewerid !== \(int\) \$USER->id\) \{/if (false) {/;
