# related_in_clamped() (the SQL cut) forgets the lock.
s/\$waits = \$mine->inactive \|\| \$mine->locked;/\$waits = \$mine->inactive;/;
