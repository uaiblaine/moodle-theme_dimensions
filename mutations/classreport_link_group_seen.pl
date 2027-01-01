# A learner's link names a group whose members the viewer may not see.
s/if \(!visibility::can_view_all_groups\(\(int\) \$course->id\)\) \{/if (false) {/;
