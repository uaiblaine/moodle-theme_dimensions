# Read a written row back by the first row of its name.
s/array_filter\(\[\$byid\[\$id\] \?\? null\]\)/array_slice(\$named[\$row['match']] ?? [], 0, 1)/;
