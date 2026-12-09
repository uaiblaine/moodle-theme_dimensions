# Read Google Meet entries from the session's early window however old, with no floor.
s/max\(\(int\) \$request\['start'\] - self::EARLY, \$floor\)/(int) \$request['start'] - self::EARLY/;
