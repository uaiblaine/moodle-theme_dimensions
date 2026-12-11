# The escape loses its own space: a parser takes the text's next space as part of the escape ("Reports /Grades").
s/sprintf\('\\\\%06x ', /sprintf('\\\\%06x', /;
