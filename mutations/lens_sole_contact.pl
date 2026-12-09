# A host counts for a conflict only when named or the course's only contact: without it co-teachers are double-booked.
s/            if \(\$entry\['named'\] \|\| count\(\$entry\['hosts'\]\) === 1\) \{/            if (true) {/;
