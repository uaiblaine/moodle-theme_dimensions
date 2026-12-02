# A hidden course is entered by anybody actively enrolled in it.
s/if \(!\$course->visible && !has_capability\('moodle\/course:viewhiddencourses', \$context\)\) \{/if (false) {/;
