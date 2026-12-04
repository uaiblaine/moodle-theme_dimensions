# Ask only the predicate: a category core hides from the reader is no longer ghosted.
s/return \\core_course_category::get\(\n\s*\$categoryid,\n\s*IGNORE_MISSING,\n\s*false,\n\s*self::core_reader\(self::SCRIPT_CATEGORY\)\n\s*\) === null;/return false;/;
