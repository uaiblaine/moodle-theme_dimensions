# Count the offers of a category the viewer may not browse: an area opening onto nothing they can see is offered.
s/foreach \(\$scope->open as \$categoryid\) \{/foreach (\$scope->population_categories() as \$categoryid) {/;
