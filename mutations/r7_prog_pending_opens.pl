# The step after a pending completion is not dated by it.
s/\$opens = \$completions\[\$previous\] \?\? 0;/\$opens = 0;/;
