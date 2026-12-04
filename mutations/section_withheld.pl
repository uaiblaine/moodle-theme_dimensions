# Leave a section of a withheld course to core: its redirect names the course's id.
s/return self::withholds\(\(int\) \$found->id, \$predicate, \$found, self::SCRIPT_SECTION\) \? self::ANSWER_GHOST : null;/return null;/;
