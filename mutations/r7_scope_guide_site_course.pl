# The site course is a Guide course (the refusal in guide_course()).
s/(array &\$memo\): \?\\stdClass \{\n\s+if \(\$courseid ===) \(int\) SITEID\)/$1 -1)/;
