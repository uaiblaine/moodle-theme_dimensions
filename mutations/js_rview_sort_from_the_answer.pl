# Turn round the order last answered: a quick second press repeats the first.
s/query\.current\.sort === key && query\.current\.direction === 'asc'/rows?.sort === key \&\& rows?.direction === 'asc'/;
