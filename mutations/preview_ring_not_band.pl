# Point the showcase's accent back at the navbar's band: the preview's ring then follows a colour
# measured against the navbar, which over Moodle's default blue reads 1.5:1 on the page.
s/^(\s*--dim-accent: )var\(--dim-ds-accent-highlight, #4456ff\);/${1}var(--dimensions-navbar-band, var(--dim-ds-accent-highlight, #4456ff));/m;
