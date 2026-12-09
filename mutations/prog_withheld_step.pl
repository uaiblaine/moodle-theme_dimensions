# A withheld course is no step.
s/static\ fn\(array\ \$leaf\)\:\ bool\ \=\>\ \$leaf\[\'type\'\]\ \!\=\=\ \'course\'\ \|\|\ isset\(\$courses\[\$leaf\[\'courseid\'\]\]\)/static fn(array \$leaf): bool => true/;
