# An issue of somebody else recorded for this allocation is linked.
s/AND i\.userid = :userid/AND (i.userid = :userid OR 1 = 1)/;
