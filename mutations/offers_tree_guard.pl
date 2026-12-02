# The tree offers every open area again, whatever it holds for the viewer.
s/if \(!\$scope->is_open\(\$childid\) \|\| !\$scope->is_relevant\(\$childid\)\) \{/if (!\$scope->is_open(\$childid)) {/;
