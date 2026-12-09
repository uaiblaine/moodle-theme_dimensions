# A Meet room names its organiser only for the item's own course.
s/            if \(\$meet && \(int\) \$meet->course === \(int\) \$item\['courseid'\]\) \{/            if (\$meet) {/;
