# A visitor's prices read the whole subtree's instances instead of the page's courses'.
s/self::classify\(\$courseids, \$scope, true\)/self::classify(\$courseids, \$scope)/;
