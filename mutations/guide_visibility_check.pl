# A hidden course needs viewhiddencourses: core's event factory never checks it for a course event.
s/        if \(!\$row->visible && !has_capability\('moodle\/course:viewhiddencourses', \$context\)\) \{/        if (false) {/;
