# Read the unscheduled rooms again once the lock is held, without looking at what another process stored meanwhile.
s/(try \{\s*)\$rows = self::unscheduled_rows\(\$cache->get\(self::UNSCHEDULED_KEY\), \$now\);/${1}\$rows = null;/;
