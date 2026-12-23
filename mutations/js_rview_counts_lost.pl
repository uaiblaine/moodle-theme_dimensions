# Forget the counts a dropped or failed read was bringing: the panel keeps the old ones.
s/countsowed\.current = countsowed\.current \|\| facets;/countsowed.current = facets;/;
