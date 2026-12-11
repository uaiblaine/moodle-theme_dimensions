# A step whose completion is pending shows course progress: its course row is read and measured. Both guards go, the
# fetch's (R8-B2) and the step's, which stays for a course that is also a step not pending.
s/isset\(\$this->records\[\$courseid\]\) && !\$step\[.pending.\]\)/isset(\$this->records[\$courseid]))/;
s/\$step\[.courseid.\] && !\$step\[.pending.\]$/\$step['courseid']/m;
