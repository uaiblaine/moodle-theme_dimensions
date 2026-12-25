# Accept an activity of another course, whose learners are not this course's.
s/get_coursemodule_from_id\('', \$moduleid, \$courseid, false/get_coursemodule_from_id('', \$moduleid, 0, false/;
