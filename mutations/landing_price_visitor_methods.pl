# The earlier wrong draft: a visitor's prices offered as methods, so the page arms core's payment dialogue for them.
s/self::visitor_methods\(\$instances, \$plugins\),/array_merge(self::visitor_methods(\$instances, \$plugins), self::visitor_prices(\$instances, \$plugins)),/;
