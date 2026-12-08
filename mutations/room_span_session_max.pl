# A room's window is a session only up to SESSION_MAX: without the bound a room open for days is a bar.
s/ && \$span <= self::SESSION_MAX \? \$span : 0;/ ? \$span : 0;/;
