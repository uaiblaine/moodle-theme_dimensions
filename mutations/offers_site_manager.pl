# Judge the site-wide category manager too: the categories they manage are pruned like anybody's.
s/return !has_capability\(self::MANAGE, \\core\\context\\system::instance\(\), \$scope->viewerid\);/return true;/;
