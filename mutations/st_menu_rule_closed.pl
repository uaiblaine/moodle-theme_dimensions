# A role or cohort rule that lost a key no longer closes its menu or item.
s/\$closed = \$closed \|\| \$lost;/\$closed = false;/;
