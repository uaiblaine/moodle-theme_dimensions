# The calendar's steps count a delayed completion before its time.
s/\$effective = static fn\(int \$itemid\): bool => self::in_effect\(\$completions, \$itemid, \$now\);/\$effective = static fn(int \$itemid): bool => isset(\$completions[\$itemid]);/;
