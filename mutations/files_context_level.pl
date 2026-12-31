# Accept any context whose instance id happens to be a public course's id.
s/\$context->contextlevel != CONTEXT_COURSE \|\| //;
