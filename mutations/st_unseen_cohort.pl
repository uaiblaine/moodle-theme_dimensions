# No cohort is unseen.
s/return !isset\(\$this->cohortsseen\[\$id\]\) && /return false \&\& /;
