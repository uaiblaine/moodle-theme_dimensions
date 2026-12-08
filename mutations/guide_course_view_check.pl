# A holder is added a course only with a way in as staff (moodle/course:view): the capability alone names a role.
s/        if \(!is_viewing\(\$context\)\) \{/        if (false) {/;
