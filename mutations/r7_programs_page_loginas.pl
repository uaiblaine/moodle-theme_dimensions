# programs::page() answers a course-scoped log in as session (the one after the 'the program reaches' comment).
s/(the program reaches beyond that course\.\n\s+if \(scope::loginas_course\(\) >) 0\)/$1 99999999)/;
