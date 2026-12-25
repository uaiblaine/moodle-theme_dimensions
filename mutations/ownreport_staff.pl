# Send whoever reads the course's learners to a report of their own when they are a learner as well.
s/if \(has_capability\(classreport::USERVIEW, \$coursecontext\)\) \{/if (false) {/;
