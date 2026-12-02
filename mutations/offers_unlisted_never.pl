# Never name an unlisted course, even one the viewer could enrol in now.
s/return array_column\(access::filter_courses\(\$courses\), 'category'\);/return [];/;
