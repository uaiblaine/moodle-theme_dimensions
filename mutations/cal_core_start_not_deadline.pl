# Every actionable event that has passed is overdue, a program's start included.
s/\n                && !in_array\(\$event->get_type\(\), self::NOT_DEADLINES\[\(string\) \$event->get_component\(\)\] \?\? \[\], true\)//;
