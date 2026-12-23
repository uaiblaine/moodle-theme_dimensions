# Count the facet options over a population no filter of this request ever narrowed: the numbers
# beside the pills then describe the category rather than the page, and a reader picking an option
# that says nine is shown two. Only the count is changed, so the page's own rows stay as filtered.
s/facets::groups\(\$fields, \$values, \$ids, \$criteria->fields\);/facets::groups(\$fields, \$values, array_keys(self::gate(\$scope, self::records(\$scope, new criteria(\$scope->rootid)))), \$criteria->fields);/;
