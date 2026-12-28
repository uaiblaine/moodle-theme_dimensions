# Arm the dark rules without the dark file: the body class is written whenever the site's logo is shown, so a
# site with no dark file hides nothing yet the class claims a variant exists.
s/if \(self::url\(\) !== null && !self::tenant_logo_in_force\(\)\) \{/if (!self::tenant_logo_in_force()) {/;
