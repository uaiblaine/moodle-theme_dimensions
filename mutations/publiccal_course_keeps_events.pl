# Every bump empties the shared cache: a change of one half drops the other's answers too.
s/^(            self::mint\(\$half, \$now\);)$/$1\n            \\cache::make('theme_dimensions', self::ANSWERS)->purge();/m;
