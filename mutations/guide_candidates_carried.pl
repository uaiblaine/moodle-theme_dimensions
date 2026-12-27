# A course whose only event of the day is a session from the evening before is one of a holder's added courses.
s/\$runningsql \.= \" OR e\.id \{\$carriedsql\}\";/\$runningsql .= \" OR (1 = 0 AND e.id {\$carriedsql})\";/;
