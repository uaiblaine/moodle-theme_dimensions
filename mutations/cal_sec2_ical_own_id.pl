# Read the feed's modinfo for another account's id.
s/return self::feed_as\(\$user, \(int\) \$user->id, /return self::feed_as(\$user, (int) \$user->id + 1, /;
