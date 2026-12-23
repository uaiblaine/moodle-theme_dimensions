# Each round of related courses builds the whole root scope again.
s/\$root \?\?= population::gate_scope\(\);/\$root = population::gate_scope();/;
