# Delete rows while a refused record's own row may go by another name.
s/\[plan::NEW, plan::CHANGES, plan::UNCHANGED\]/[plan::NEW, plan::CHANGES, plan::UNCHANGED, plan::INVALID]/;
