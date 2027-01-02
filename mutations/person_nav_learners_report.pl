# The report's selector of learners stays under the header that has them.
s/(\$person->navigation\(\$this\);\n\s+\$data->users = \[\];\n\s+\$data->hasusers = )false/${1}true/;
