# The answer says it was cut: without it the client never shows the line nor "Load all".
s/            \$total > count\(\$added\)\n/            false\n/;
