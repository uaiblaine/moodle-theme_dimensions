# The items of every program come from one statement.
s/return\ array_map\(static\ fn\(array\ \$rows\)\:\ structure\ \=\>\ structure\:\:of\(\$rows\)\,\ \$items\)\;/return array_combine(\$programids, array_map(static fn(int \$id): structure => structure::of(\n            \$GLOBALS['DB']->get_records('tool_muprog_item', ['programid' => \$id])\n        ), \$programids));/;
