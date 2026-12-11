# The account's rows service answers the root with a price facet it does not read.
s/\n\s+\|\| \$params\['price'\] !== ''//;
