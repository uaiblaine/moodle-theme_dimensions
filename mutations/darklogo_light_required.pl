# Paint the dark file without Boost Union's light partner, which the page does not show.
s/if \(empty\(get_config\('theme_boost_union', self::LIGHT\)\)\) \{/if (false) {/;
