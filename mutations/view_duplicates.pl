# Take the first of two courses for the one core's MUST_EXIST would refuse.
s/\$found = count\(\$rows\) === 1 \? reset\(\$rows\) : null;/\$found = count(\$rows) >= 1 ? reset(\$rows) : null;/;
