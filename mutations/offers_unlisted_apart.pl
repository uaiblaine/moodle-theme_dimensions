# Count an unlisted course's offer as a listed one, whatever local_unlistedcourses would name to the viewer.
s/if \(\(int\) \$row->discoverability === discoverability::STATE_UNLISTED\) \{/if (false) {/;
