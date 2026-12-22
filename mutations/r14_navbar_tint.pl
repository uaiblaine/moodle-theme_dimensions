# Paint a tinted navbar with the brand colour.
s/if\(\$dimensions-navbar-tint == null, (rgba\(var\(--#\{\$prefix\}primary-rgb\), 1\)), \$dimensions-navbar-tint\)/$1/;
