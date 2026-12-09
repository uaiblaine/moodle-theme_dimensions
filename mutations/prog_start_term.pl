# Attendance and credits steps wait for the allocation to start.
s/\$locked\ \=\ \$courseid\ \?\ isset\(\$locks\[\$courseid\]\)\ \:\ \!\$started\;/\$locked = \$courseid ? isset(\$locks[\$courseid]) : false;/;
