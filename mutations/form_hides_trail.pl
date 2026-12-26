# The course form offers the trail without mod_subcourse, and the selection without mod_noticeboard.
s/ \|\| !landingfields::hides_option\(landingfields::SHORTNAME_MODEL, \$value\)\) \{/ || true) {/;
