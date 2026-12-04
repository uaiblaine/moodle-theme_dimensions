# An import maps a category the user could not see.
s/\x27category\x27 => \$this->unseen_category\(\$id\),\n(\s*)default => false,/\x27category\x27 => false,\n$1default => false,/;
