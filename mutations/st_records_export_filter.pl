# The export lists every row of a table, not only the ones the user may write.
s/fn\(\\stdClass \$row\) => \$handler->exportable\(\$row\)/fn(\\stdClass \$row) => true/;
