# Redirect during maintenance mode, where core shows its maintenance page.
s/return !empty\(\$CFG->maintenance_enabled\)/return false \&\& !empty(\$CFG->maintenance_enabled)/;
