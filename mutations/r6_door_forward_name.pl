# The earlier draft: the forward asks who may read the grouping, so a visitor sent to log in loses a holder's grouping.
s/(route is reached\.\n(?:.*\n){2}\s*)\$group = self::scalar_param\(self::PARAM_GROUP\);/$1\$group = self::group_from_request();/;
