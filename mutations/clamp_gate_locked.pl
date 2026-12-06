# gate() (the PHP cut) forgets the lock: a locked course in a plugin-clamped category is withheld.
s/\$related = \$mine && \(\$mine->active \|\| \$mine->inactive \|\| \$mine->locked\);/\$related = \$mine \&\& (\$mine->active || \$mine->inactive);/;
