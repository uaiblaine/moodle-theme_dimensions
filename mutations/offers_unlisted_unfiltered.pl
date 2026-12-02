# Name every unlisted course with an offer, without asking local_unlistedcourses.
s/return array_column\(access::filter_courses\(\$courses\), 'category'\);/return array_column(\$courses, 'category');/;
