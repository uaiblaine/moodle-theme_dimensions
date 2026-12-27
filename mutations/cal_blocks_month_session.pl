# A room's opening in core's month context takes its session's length, so it counts on both its days.
s/(\. \$id\]\['timeduration'\] = )\$span;/${1}0;/;
