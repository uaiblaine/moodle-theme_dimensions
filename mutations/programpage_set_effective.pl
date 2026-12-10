# A set's delayed completion folds it before its time.
s/static fn\(int \$setid\): bool => self::in_effect\(\$completions, \$setid, \$now\)/static fn(int \$setid): bool => isset(\$completions[\$setid])/;
