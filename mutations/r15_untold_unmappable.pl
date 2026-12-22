# Delete rows while a record without a key has no row that can be told.
s/\[plan::NEW, plan::CHANGES, plan::UNCHANGED\]/[plan::NEW, plan::CHANGES, plan::UNCHANGED, plan::UNMAPPABLE]/;
