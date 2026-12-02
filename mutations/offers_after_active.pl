# Count any enrolment in the prerequisite, a suspended one included, as working towards it.
s/            if \(\$mine->active\) \{\n                \$active/            if (true) {\n                \$active/;
