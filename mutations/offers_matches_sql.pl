# And one cut in SQL.
s/(self::offer_matches\(\$scope, \$criteria, \$tally\);.*?)self::offer_matches\(\$scope, \$criteria, \$tally\);/$1/s;
