# Hold a restore to the fields an import requires.
s/\$this->restoring \? !isset\(\$item\[\$field\]\) : //;
