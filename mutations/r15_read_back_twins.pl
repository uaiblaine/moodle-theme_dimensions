# Read back a new row by the first row of its name.
s/: \(\$named\[\$row\['match'\]\] \?\? \[\]\) as \$now/: array_slice(\$named[\$row['match']] ?? [], 0, 1) as \$now/;
