# Leave a missing section to core, whose "not found" page tells it from a section of a withheld course.
s/if \(\$courseid === false\) \{\n(\s*)return self::ANSWER_GHOST;/if (\$courseid === false) {\n$1return null;/;
