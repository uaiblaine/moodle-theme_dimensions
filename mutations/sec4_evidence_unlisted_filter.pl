# Stop asking local_unlistedcourses: an unlisted course is named to a mentor in the Filters panel.
s/if \(\$listed && class_exists\(self::PREDICATE\)\) \{/if (false) {/;
