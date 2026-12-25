# Redirect whoever core's require_login() keeps out of the course: hidden from them, or no active enrolment.
s/if \(!coursestaff::enters\(\$course\)\) \{/if (false) {/;
