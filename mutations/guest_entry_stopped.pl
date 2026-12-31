# The guest entry leads into a selection that is suspended or cancelled.
s/ && !\$isstopped && guestaccess/ \&\& guestaccess/;
