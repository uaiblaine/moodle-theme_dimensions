# Filter by any course id: the answer confirms a course the viewer may not discover.
s/if \(!\$course \|\| !self::discoverable\(\[\$filters\['courseid'\]\]\)\) \{/if (!\$course) {/;
