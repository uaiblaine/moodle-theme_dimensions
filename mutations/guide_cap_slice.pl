# The added courses are cut at the cap: without it the first answer carries every eligible course.
s/            if \(count\(\$added\) < \$cap\) \{/            if (true) {/;
