# The submission writes a locked pairs field whoever saves the course.
s/if \(!\$field \|\| !\\core_course\\customfield\\course_handler::create\(\)->can_edit\(\$field, \(int\) \$course->id\)\) \{\n            return;\n        \}\n//;
