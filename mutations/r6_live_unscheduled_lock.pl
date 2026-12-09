# Lock a resource nobody else locks for the unscheduled rooms' read: in effect no lock.
s/get_lock\(self::UNSCHEDULED_KEY, self::LOCK_WAIT\)/get_lock(self::UNSCHEDULED_KEY . '_mutant', self::LOCK_WAIT)/;
