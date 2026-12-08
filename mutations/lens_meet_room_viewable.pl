# item_rooms() gives a Meet room only for an activity the viewer may open.
s/ && \(\$viewable\['googlemeet'\]\[\$instance\] \?\? 0\) === \$courseid//;
