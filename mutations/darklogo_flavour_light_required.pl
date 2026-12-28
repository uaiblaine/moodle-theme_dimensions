# Use a flavour's dark file beside the site's light logo, which Boost Union's same-level rule does not show.
s/if \(empty\(\$flavour->\{self::FLAVOUR_LIGHT\}\)\) \{/if (false) {/;
