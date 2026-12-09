# A completion counts only once its time has come.
s/return isset\(\$completions\[\$itemid\]\) && \$completions\[\$itemid\] <= \$now;/return isset(\$completions[\$itemid]);/;
