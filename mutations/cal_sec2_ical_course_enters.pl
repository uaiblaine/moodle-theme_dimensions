# Read a course calendar's course through can_access_course().
s/\\theme_dimensions\\local\\coursestaff::enters\(\$selectedcourse\)/can_access_course(\$selectedcourse, \$user)/;
