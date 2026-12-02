# Open the class report to a viewer who does not enter the course as staff.
s/if \(!coursestaff::enters\(get_course\(\(int\) \$context->instanceid\)\)\) \{/if (false) {/;
