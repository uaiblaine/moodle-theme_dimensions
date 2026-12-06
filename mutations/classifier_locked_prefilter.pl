# Every course is asked about, not only the suspended ones.
s/if \(\(\$scope->enrolments\[\$courseid\]->type \?\? null\) === access::RELATIONSHIP_SUSPENDED\) \{/if (true) {/;
