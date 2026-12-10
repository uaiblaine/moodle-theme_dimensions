# A step completed whose completion is still pending is the step the learner is on.
s/!\$done && !\$pending && !\$notrequired/!\$done \&\& !\$notrequired/;
