# A hidden course needs viewhiddencourses: core's event factory never checks it for a course event.
s/(function eligible\(.*?)        if \(!\$row->visible && !has_capability\('moodle\/course:viewhiddencourses', \$context\)\) \{/$1        if (false) {/s;
