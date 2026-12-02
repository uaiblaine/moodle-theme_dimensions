# Drop the enrolled exemption: a learner loses a course of their own from the Filters panel.
s/!\\core_course_category::can_view_course_info\(\$row\) && !is_enrolled\(\$context, null, '', true\)/!\\core_course_category::can_view_course_info(\$row)/;
