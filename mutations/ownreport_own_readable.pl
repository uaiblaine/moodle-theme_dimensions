# Redirect a viewer core refuses their own competencies.
s/if \(!user_competency::can_read_user_in_course\(\$userid, \$courseid\)\) \{/if (false) {/;
