# Stamp a read's facts with the request's start, not the instant the read ended.
s/\$at = \$now \+ max\(0, time\(\) - \$before\);/\$at = \$now;/;
