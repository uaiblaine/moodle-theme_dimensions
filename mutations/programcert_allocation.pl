# An issue recorded for another allocation of the same program and person is linked.
s/WHERE ci\.allocationid = :allocationid AND/WHERE (ci.allocationid = :allocationid OR 1 = 1) AND/;
