# An event is admitted only for a course that was added.
s/        if \(!\$course \|\| !isset\(\$this->added\[\(int\) \$course->get\('id'\)\]\)\) \{/        if (!\$course) {/;
