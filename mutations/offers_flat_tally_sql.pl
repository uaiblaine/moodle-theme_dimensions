# Nor of one cut in SQL.
s/(self::tree_offers_matches\(\$scope, \$criteria\).*?)\n            \|\| self::tree_offers_matches\(\$scope, \$criteria\)/$1/s;
