# A scope built for another viewer is told the current user's programs.
s/if \(\$scope->viewerid <= 0 \|\| \$scope->viewerid !== \(int\) \$USER->id\) \{/if (\$scope->viewerid <= 0) {/;
