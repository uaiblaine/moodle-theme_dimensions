# A server not available leaves no mark: the next read calls it again.
s/\$cache->set\(self::UNAVAILABLE_KEY, \[.at. => \$now \+ \$elapsed\]\);/\$cache->get(self::UNAVAILABLE_KEY);/;
