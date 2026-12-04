# The export writes the real key of a cohort or category its user could not see.
s/return \$this->hideunseen && \$this->unseen\(\$id, \$kind\);/return false;/;
