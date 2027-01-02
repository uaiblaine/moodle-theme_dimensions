# The picker reads the session's or every group instead of the one posted through the group rule.
s/self::learners\(\$context, 'u\.id', \$groupid\)/self::learners(\$context, 'u.id', 0)/;
