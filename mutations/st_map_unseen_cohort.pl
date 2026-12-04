# An import maps a cohort the user could not see.
s/\x27cohort\x27 => \$this->unseen_cohort\(\$id\),\n(\s*)\x27category\x27 => \$this->unseen_category\(\$id\),\n(\s*)default => false,/\x27cohort\x27 => false,\n$1\x27category\x27 => \$this->unseen_category(\$id),\n$2default => false,/;
