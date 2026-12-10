# The earlier draft: the mark is stamped when the read began, so a call that hung spends the backoff on its own wait.
s/\[.at. => \$now \+ \$elapsed\]/['at' => \$now]/;
