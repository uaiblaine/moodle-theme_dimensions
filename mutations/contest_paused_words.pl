# The banner says that a method with no limits has its date to be set, where the schedule says it has no end.
s/\$dates = timetable::dates\(\$stage\);/\$dates = when::period(\$stage['timestart'], \$stage['timeend']) ?: get_string('contest_undated', self::COMPONENT);/;
