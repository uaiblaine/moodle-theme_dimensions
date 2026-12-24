# The request that waited for the lock builds the index the one before it stored.
s/\$index = self::kept\(\$token, \$signature, \$now\);/\$index = null;/;
