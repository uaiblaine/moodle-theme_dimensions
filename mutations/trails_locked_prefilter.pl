# Every trail is asked about, not only the suspended ones.
s/if \(\(\$enrolments\[\(int\) \$courseid\]->type \?\? null\) === access::RELATIONSHIP_SUSPENDED\) \{/if (true) {/;
