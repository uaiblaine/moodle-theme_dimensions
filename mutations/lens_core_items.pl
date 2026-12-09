# Only a core event of a course carries a lens: without it the site's and a user's places are rooms.
s/            if \(\$item\['source'\] !== core_events::SOURCE \|\| !range::course_bound\(\$item\)\) \{/            if (false) {/;
