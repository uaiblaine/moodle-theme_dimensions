# Let the guest account and a session with nobody logged in through to the course and the enrolment.
s/if \(\$userid <= 0 \|\| \$guest\) \{/if (false) {/;
