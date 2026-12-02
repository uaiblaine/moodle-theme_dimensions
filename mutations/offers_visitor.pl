# Judge a visitor too: the anonymous shell's own rule would be pruned again by one written for accounts.
s/if \(!self::enabled\(\) \|\| \$scope->viewerid <= 0\) \{/if (!self::enabled()) {/;
