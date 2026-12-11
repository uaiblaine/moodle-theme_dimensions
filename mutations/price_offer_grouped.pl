# The grouped page classifies for the price facet as a flat one does.
s/if \(!\$scope->anonymous && !\$criteria->is_grouped\(\) && price::enabled\(\)\) \{/if (!\$scope->anonymous \&\& price::enabled()) {/;
