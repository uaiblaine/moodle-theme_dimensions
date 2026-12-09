# A card counts a delayed completion before its time.
s/static fn\(int \$itemid\): bool => self::in_effect\(\$done, \$itemid, \$now\)/static fn(int \$itemid): bool => isset(\$done[\$itemid])/;
