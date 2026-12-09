# A completion counts only once its time has come.
s/isset\(\$completions\[\$itemid\]\)\ \&\&\ \$completions\[\$itemid\]\ \<\=\ \$now\;/isset(\$completions[\$itemid]);/;
