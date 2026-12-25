# Redirect a viewer core refuses the course's competencies.
s/if \(!has_any_capability\(classreport::COURSEVIEW, \$coursecontext\)\) \{/if (false) {/;
