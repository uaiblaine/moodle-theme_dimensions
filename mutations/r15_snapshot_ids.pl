# Keep a snapshot's records without their rows' ids.
s/\$records\[\$name\]\[\$n\]\[self::ROWID\] = \(int\) \$row->id;//;
