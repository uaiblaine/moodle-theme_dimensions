# Any value of the grouping parameter is forwarded to the route.
s/if \(in_array\(\$group, self::GROUPS, true\)\) \{\n                \$params\[self::PARAM_GROUP\]/if (true) {\n                \$params[self::PARAM_GROUP]/;
