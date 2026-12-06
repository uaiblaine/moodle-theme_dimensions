# The enrolment page of a locked course is never forwarded to the program.
s/if \(self::waits_in_program\(\(int\) \$course->id\)\) \{/if (false) {/;
