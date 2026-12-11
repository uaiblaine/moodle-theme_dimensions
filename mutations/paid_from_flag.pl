# Costs that differ are never flagged "from".
s/'from' => count\(\$costs\) > 1,/'from' => false,/;
