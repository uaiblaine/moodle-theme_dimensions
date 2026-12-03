# Name any course to a visitor or the guest: the band of a course that is not public is drawn for them.
s/return publicaccess::is_public\(\(int\) \$course->id\) \? \$course : null;/return \$course;/;
