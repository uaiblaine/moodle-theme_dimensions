# The stamp without the count of gateway rows: a row added with an older time leaves it unmoved.
s/ \. ':' \. \$gateway \. ':' \. \$count,/ . ':' . \$gateway,/;
