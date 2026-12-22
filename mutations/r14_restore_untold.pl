# Delete rows while a record without an id has no row that can be told.
s/\$untold \|\| !in_array\(/false \&\& !in_array(/;
