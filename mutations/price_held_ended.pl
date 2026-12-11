# An event with an end date still to come is held.
s/\$enddate > 0 && \$enddate < \$now;/\$enddate > 0;/;
