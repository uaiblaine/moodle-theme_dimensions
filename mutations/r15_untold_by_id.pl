# Take a record's id for its row's, though that row is gone.
s/if \(\$restores && !isset\(\$byid\[\$n\]\)\)/if (\$restores \&\& !isset(\$list[\$n][self::ROWID]))/;
