# A category manager gets nothing from managing it: an empty category they manage is pruned.
s/if \(\$context && has_capability\(self::MANAGE, \$context, \$scope->viewerid\)\) \{/if (false) {/;
