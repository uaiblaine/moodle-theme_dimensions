# Let the root read an organisation off its address as well as its search: a filter the root draws
# no control for then narrows or reorders it with nothing on the page admitting it.
s/(return new self\(0, \[\n)(\s+)('search' => self::param)/$1$2'sort' => self::param(self::PARAM_SORT, '', PARAM_ALPHA),\n$2$3/;
