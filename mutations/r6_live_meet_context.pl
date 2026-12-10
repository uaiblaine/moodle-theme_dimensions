# Read Google Meet entries of any context, the activity's instance id alone deciding.
s/WHERE contextid \{\$ctxsql\} AND/WHERE (contextid {\$ctxsql} OR 1 = 1) AND/;
