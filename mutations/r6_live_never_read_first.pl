# Put the expired keys before the never-read ones under the remote budget.
s/\$missing = \$unread \+ \$expired;/\$missing = \$expired + \$unread;/;
