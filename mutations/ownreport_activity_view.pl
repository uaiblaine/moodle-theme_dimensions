# Redirect a viewer core refuses the activity's competencies.
s/if \(\$cm && !has_any_capability\(classreport::COURSEVIEW, \$learnercontext\)\) \{/if (false) {/;
