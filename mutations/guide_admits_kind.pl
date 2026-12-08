# Only a course or an activity event of an added course is admitted: a component's event is not.
s/        if \(\$key !== keys::COURSE && \$key !== keys::ACTIVITY\) \{/        if (false) {/;
