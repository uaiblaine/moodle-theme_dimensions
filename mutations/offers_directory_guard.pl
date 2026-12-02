# The root's directory offers every open top-level area again.
s/if \(\$scope->is_open\(\$childid\) && \$scope->is_relevant\(\$childid\)\) \{/if (\$scope->is_open(\$childid)) {/;
