# Each course is judged in its own context: without it a course of another category, or one whose context prohibits
# the Guide, names its teachers.
s/\$granted\[\$courseid\] = \$context && has_capability\(scope::GUIDE_CAPABILITY, \$context\);/\$granted[\$courseid] = (bool) \$context;/;
