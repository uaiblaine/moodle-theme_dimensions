# The scope never asks the rule: every area is offered, the setting on or off.
s/if \(\$areas && offers::applies\(\$scope\)\) \{/if (false) {/;
