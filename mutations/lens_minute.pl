# Two sessions clash from one shared minute on: without the threshold thirty seconds are a conflict.
s/min\(\$end, \$otherend\) - \$start >= self::MINUTE/min(\$end, \$otherend) - \$start > 0/;
