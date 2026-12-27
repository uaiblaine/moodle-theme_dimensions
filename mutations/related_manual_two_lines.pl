# The step would append the manual line to a select that already has a third line.
s/(function append_option.*?)count\(array_filter\(\$lines, \x27strlen\x27\)\) !== \$value - 1/$1count(array_filter(\$lines, \x27strlen\x27)) < \$value - 1/s;
