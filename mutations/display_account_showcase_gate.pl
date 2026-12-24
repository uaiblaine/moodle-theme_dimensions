# An account is shown every referenced course, hidden and unlisted ones included.
s/\$admitted = population::admitted\(\$root \?\? population::gate_scope\(\), \$rows\);/\$admitted = \$rows;/;
