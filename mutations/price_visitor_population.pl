# A visitor's population is never priced: the facet is never offered to a visitor.
s/if \(\$scope->anonymous && \$offerable\) \{/if (false) {/;
