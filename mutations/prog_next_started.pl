# No step is the next one before the allocation starts.
s/\$next\ \=\ \!\$taken\ \&\&\ \$started\ \&\&\ /\$next = !\$taken && /;
