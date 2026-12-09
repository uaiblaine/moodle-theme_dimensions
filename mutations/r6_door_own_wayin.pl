# A calendar course is answered for without an active enrolment or a way in as staff.
s/if \(!\$enrolled && !is_viewing\(\$context, \$this->viewerid\)\) \{/if (false) {/;
