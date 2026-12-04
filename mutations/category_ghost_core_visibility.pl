# Ask only the predicate: a category core hides from the reader is no longer ghosted.
s/return \\core_course_category::get\(\$categoryid, IGNORE_MISSING\) === null;/return false;/;
