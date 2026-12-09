# An ended allocation closes what is left.
s/\$closed\ \=\ \$end\ \&\&\ \$end\ \<\ \$now\;/\$closed = false;/;
