# Stop asking for viewparticipants in the batch: a course that withholds its list no longer withholds profiles.
s/\$viewable\[\$courseid\] = \$coursecontext\n\s*&& has_capability\('moodle\/course:viewparticipants', \$coursecontext\)\n/\$viewable[\$courseid] = \$coursecontext\n/;
