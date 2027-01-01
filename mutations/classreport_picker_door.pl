# The picker's service skips the class report's door.
s/classreportengine::locate\(\$params\['courseid'\]\)/\\core\\context\\course::instance(\$params['courseid'])/;
