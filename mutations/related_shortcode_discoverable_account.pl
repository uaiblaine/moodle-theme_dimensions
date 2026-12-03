# Name a course an account would be ghosted off: its band is drawn, and the editors' notice tells it from a missing one.
s/return redirector::is_ghosted\(\(int\) \$course->id\) \? null : \$course;/return \$course;/;
