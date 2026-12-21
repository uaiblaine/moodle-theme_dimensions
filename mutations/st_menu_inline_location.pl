# A menu in inline mode is written at a location without the inline mode.
s/if \(!\$location->menu_supports_inline_mode\(\)\) \{/if (false) {/;
