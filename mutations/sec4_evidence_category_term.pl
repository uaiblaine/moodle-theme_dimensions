# Drop core's category term: a course in a category the viewer may not list is named.
s/if \(!\\core_course_category::can_view_course_info\(\$row\) && !is_enrolled\(\$context, null, '', true\)\) \{/if (false) {/;
